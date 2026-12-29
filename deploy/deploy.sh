#!/usr/bin/env bash
# Déploiement sur le VPS : build local, envoi d'une nouvelle release, bascule atomique du lien « current ».
# Usage : deploy/deploy.sh [utilisateur@hôte]
# Prérequis serveur (une fois) : /var/www/portfolio-app/shared/.env.local (voir README).
set -euo pipefail

HOST="${1:-mmi24c04@mmi24c04.mmi-troyes.fr}"
APP=/var/www/portfolio-app
RELEASE="$(date +%Y%m%d%H%M%S)"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
BUILD="$(mktemp -d)"
trap 'rm -rf "$BUILD"' EXIT

echo "→ Build de la release $RELEASE"
git -C "$ROOT" archive HEAD | tar -x -C "$BUILD"
# Image PHP de build : php:8.5-cli + intl, gd, pdo_mysql + composer (voir README)
docker run --rm -u "$(id -u):$(id -g)" -v "$BUILD:/app" -w /app -e COMPOSER_HOME=/tmp/c -e APP_ENV=prod -e APP_SECRET=build "${PHP_IMAGE:-pf-php}" sh -c '
  composer install --no-dev --optimize-autoloader --classmap-authoritative --no-interaction --no-progress --no-scripts &&
  php bin/console importmap:install && php bin/console asset-map:compile && rm -rf var'

# L'admin est compilé depuis la copie de HEAD : un fichier non commité ne part jamais en production.
(cd "$BUILD/admin" && npm ci --silent && npm run build --silent)
rm -rf "$BUILD/admin" "$BUILD/tests" "$BUILD/compose.yaml"

echo "→ Envoi sur $HOST"
ssh "$HOST" "mkdir -p $APP/releases/$RELEASE"
rsync -az --delete "$BUILD/" "$HOST:$APP/releases/$RELEASE/" || { ssh "$HOST" "rm -rf $APP/releases/$RELEASE"; echo "✗ Envoi interrompu, le site n'a pas changé" >&2; exit 1; }

echo "→ Activation"
ssh "$HOST" bash -s -- "$APP" "$RELEASE" <<'REMOTE'
# -E : le piège d'erreur ci-dessous vaut aussi dans la fonction c()
set -Eeuo pipefail
APP="$1"; R="$APP/releases/$2"
PREVIOUS="$(readlink -f "$APP/current" || true)"
CNF=""
# Échec avant la bascule : le site n'a pas bougé, et la release ratée ne doit pas compter parmi celles qu'on garde.
trap 'echo "✗ Échec avant la bascule : release $(basename "$R") supprimée, le site n’a pas changé" >&2; cd /; rm -f "$CNF"; sudo rm -rf "$R"' ERR
cd "$R"
ln -sfn "$APP/shared/.env.local" .env.local
rm -rf var public/uploads
mkdir -p "$APP/shared/var/log" "$APP/shared/var/sessions" "$APP/shared/uploads"
# Dossiers seulement, jamais leur contenu : PHP refuse les fichiers de session qui ne sont pas à www-data
for d in "$APP/shared/var/log" "$APP/shared/var/sessions" "$APP/shared/uploads"; do
  sudo chown "$(id -un)":www-data "$d" && sudo chmod 2775 "$d"
done
# Cache propre à chaque release (jamais partagé : l'ancienne release sert encore pendant la préparation) ;
# seuls les journaux, les sessions et les fichiers envoyés sont partagés.
mkdir var
ln -sfn "$APP/shared/var/log" var/log
ln -sfn "$APP/shared/var/sessions" var/sessions
ln -sfn "$APP/shared/uploads" public/uploads
sudo chgrp -R www-data "$R" && sudo chmod -R g+rX,o-rwx "$R"
sudo chmod 2775 var
c() { sudo -u www-data php -d memory_limit=256M bin/console --env=prod --no-interaction "$@"; }
c cache:clear
# Sauvegarde de la base avant les migrations (5 dernières gardées dans shared/backups)
mkdir -p "$APP/shared/backups" && chmod 700 "$APP/shared/backups"
CNF="$(mktemp)" && chmod 600 "$CNF"
sudo -u www-data php -r 'require "vendor/autoload.php"; (new Symfony\Component\Dotenv\Dotenv())->bootEnv(".env"); $u = parse_url($_SERVER["DATABASE_URL"]); printf("#base=%s\n[client]\nhost=%s\nport=%d\nuser=%s\npassword=\"%s\"\n", trim($u["path"], "/"), $u["host"], $u["port"] ?? 3306, rawurldecode($u["user"]), addcslashes(rawurldecode($u["pass"] ?? ""), "\\\""));' > "$CNF"
DUMP="$(command -v mariadb-dump || command -v mysqldump)"
"$DUMP" --defaults-extra-file="$CNF" --single-transaction --no-tablespaces "$(sed -n 's/^#base=//p' "$CNF")" < /dev/null | gzip > "$APP/shared/backups/$2.sql.gz"
rm -f "$CNF"
ls -1t "$APP"/shared/backups/*.sql.gz | tail -n +6 | xargs -r rm -f
# Migrations avant le contrôle : la nouvelle release lit déjà les nouvelles colonnes. Elles doivent rester
# compatibles avec la release encore active (ajouts de colonnes avec valeur par défaut, pas de suppression).
c doctrine:migrations:migrate --allow-no-migration
# Tailles réduites des captures (WebP) ; ne refait que ce qui manque
c app:images:variants
# Contrôle avant bascule : la page d'accueil doit répondre 200 avec cette release
sudo -u www-data php -r 'require "vendor/autoload.php"; (new Symfony\Component\Dotenv\Dotenv())->bootEnv(".env"); $k = new App\Kernel("prod", false); $s = $k->handle(Symfony\Component\HttpFoundation\Request::create("https://ydeloustal.fr/"))->getStatusCode(); echo "Accueil : $s\n"; exit($s === 200 ? 0 : 1);'
trap - ERR
ln -sfn "$R" "$APP/current.tmp" && mv -Tf "$APP/current.tmp" "$APP/current"
# La version qu'on vient de remplacer : c'est elle, et pas « l'avant-dernier dossier », que rollback.sh remet.
if [ -n "$PREVIOUS" ]; then echo "$PREVIOUS" > "$APP/shared/previous-release"; fi
# Garde les 3 dernières releases, et toujours la précédente
ls -1dt "$APP"/releases/* | tail -n +4 | { grep -vxF "${PREVIOUS:-aucune}" || true; } | xargs -r sudo rm -rf
echo "Release active : $(readlink "$APP/current")"
REMOTE
# Vérification réelle (nginx + PHP-FPM) ; retour automatique à la release précédente en cas d'échec.
# « || CODE=000 » : une panne TLS ou une connexion refusée doit aussi déclencher le retour arrière.
sleep 2
CODE="$(curl -s -o /dev/null --max-time 15 -w '%{http_code}' "${CHECK_URL:-https://ydeloustal.fr/}?deploy=$RELEASE")" || CODE=000
if [ "$CODE" != 200 ]; then
  echo "✗ Accueil en $CODE : retour à la release précédente" >&2
  "$ROOT/deploy/rollback.sh" "$HOST"
  exit 1
fi
echo "✓ Déployé (accueil en 200)"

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

(cd "$ROOT/admin" && npm ci --silent && npm run build --silent)
mkdir -p "$BUILD/public/admin-app" && cp -r "$ROOT/public/admin-app/." "$BUILD/public/admin-app/"
rm -rf "$BUILD/admin" "$BUILD/tests" "$BUILD/compose.yaml"

echo "→ Envoi sur $HOST"
ssh "$HOST" "mkdir -p $APP/releases/$RELEASE"
rsync -az --delete "$BUILD/" "$HOST:$APP/releases/$RELEASE/"

echo "→ Activation"
ssh "$HOST" bash -s -- "$APP" "$RELEASE" <<'REMOTE'
set -euo pipefail
APP="$1"; R="$APP/releases/$2"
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
# Migrations avant le contrôle : la nouvelle release lit déjà les nouvelles colonnes. Elles doivent rester
# compatibles avec la release encore active (ajouts de colonnes avec valeur par défaut, pas de suppression).
c doctrine:migrations:migrate --allow-no-migration
# Contrôle avant bascule : la page d'accueil doit répondre 200 avec cette release
sudo -u www-data php -r 'require "vendor/autoload.php"; (new Symfony\Component\Dotenv\Dotenv())->bootEnv(".env"); $k = new App\Kernel("prod", false); $s = $k->handle(Symfony\Component\HttpFoundation\Request::create("https://ydeloustal.fr/"))->getStatusCode(); echo "Accueil : $s\n"; exit($s === 200 ? 0 : 1);'
ln -sfn "$R" "$APP/current.tmp" && mv -Tf "$APP/current.tmp" "$APP/current"
# Garde les 3 dernières releases
ls -1dt "$APP"/releases/* | tail -n +4 | xargs -r sudo rm -rf
echo "Release active : $(readlink "$APP/current")"
REMOTE
# Vérification réelle (nginx + PHP-FPM) ; retour automatique à la release précédente en cas d'échec
sleep 2
CODE="$(curl -s -o /dev/null -w '%{http_code}' "${CHECK_URL:-https://ydeloustal.fr/}?deploy=$RELEASE")"
if [ "$CODE" != 200 ]; then
  echo "✗ Accueil en $CODE : retour à la release précédente" >&2
  ssh "$HOST" "cd $APP && P=\$(ls -1t releases | sed -n 2p) && ln -sfn releases/\$P current.tmp && mv -Tf current.tmp current && readlink current"
  exit 1
fi
echo "✓ Déployé (accueil en 200)"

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
mkdir -p "$APP/shared/var" "$APP/shared/uploads"
sudo chown -R "$(id -un)":www-data "$APP/shared/var" "$APP/shared/uploads"
sudo chmod -R g+rwX "$APP/shared/var" "$APP/shared/uploads"
sudo find "$APP/shared/var" "$APP/shared/uploads" -type d -exec chmod g+s {} +
ln -sfn "$APP/shared/var" var
ln -sfn "$APP/shared/uploads" public/uploads
sudo chgrp -R www-data "$R" && sudo chmod -R g+rX,o-rwx "$R"
c() { sudo -u www-data php -d memory_limit=256M bin/console --env=prod --no-interaction "$@"; }
c cache:clear
c doctrine:migrations:migrate --allow-no-migration
ln -sfn "$R" "$APP/current.tmp" && mv -Tf "$APP/current.tmp" "$APP/current"
# Garde les 3 dernières releases
ls -1dt "$APP"/releases/* | tail -n +4 | xargs -r sudo rm -rf
echo "Release active : $(readlink "$APP/current")"
REMOTE
echo "✓ Déployé"

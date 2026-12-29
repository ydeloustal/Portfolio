#!/usr/bin/env bash
# Retour arrière : remet la release remplacée par le dernier déploiement, ou celle indiquée.
# Usage : deploy/rollback.sh [utilisateur@hôte] [release]     (sans release : la précédente)
# Le code revient en arrière, jamais la base : les sauvegardes sont dans shared/backups (voir README).
set -euo pipefail

HOST="${1:-mmi24c04@mmi24c04.mmi-troyes.fr}"
APP=/var/www/portfolio-app

ssh "$HOST" bash -s -- "$APP" "${2:-}" <<'REMOTE'
set -euo pipefail
APP="$1"
if [ -n "${2:-}" ]; then TARGET="$APP/releases/$2"; else TARGET="$(cat "$APP/shared/previous-release" 2>/dev/null || true)"; fi
if [ -z "$TARGET" ] || [ ! -d "$TARGET/public" ]; then
  echo "✗ Release introuvable : ${TARGET:-aucune}. Disponibles :" >&2; ls -1t "$APP/releases" >&2; exit 1
fi
FROM="$(readlink -f "$APP/current")"
ln -sfn "$TARGET" "$APP/current.tmp" && mv -Tf "$APP/current.tmp" "$APP/current"
echo "$FROM" > "$APP/shared/previous-release"
echo "Release active : $TARGET (remplace $FROM)"
REMOTE

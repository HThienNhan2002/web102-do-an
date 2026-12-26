#!/bin/sh
set -eu
cd /srv/boxing/CODE/boxing-shop
export PORT="${PORT:-10000}"
case "$PORT" in
  *[!0-9]*|'') echo 'Invalid port' >&2; exit 1 ;;
esac
export APP_ENV=production APP_DEBUG=false
export APP_URL="${RENDER_EXTERNAL_URL:-https://localhost}"
export ASSET_URL="$APP_URL"
export DB_CONNECTION=sqlite DB_DATABASE="$PWD/storage/boxing/demo.sqlite"
# A new key for this single-instance, ephemeral demo. Prior sessions are intentionally invalidated.
APP_KEY=$(php -r 'echo "base64:", base64_encode(random_bytes(32));')
export APP_KEY
php /opt/boxing/accounts.php
unset BOXING_ADMIN_PASSWORD BOXING_MEMBER_PASSWORD
chown www-data:www-data "$DB_DATABASE"
chmod 600 "$DB_DATABASE"
exec apache2-foreground

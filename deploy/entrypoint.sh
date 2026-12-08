#!/bin/sh
set -eu
PORT="${PORT:-10000}"
if [ -n "${RENDER_EXTERNAL_URL:-}" ]; then export APP_URL="${RENDER_EXTERNAL_URL}"; fi
sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
php artisan package:discover --ansi
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
exec apache2-foreground

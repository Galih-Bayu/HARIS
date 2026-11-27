#!/bin/sh
set -e

# Banyak PaaS gratis (Render, Koyeb, dll) menyuntikkan port lewat $PORT.
PORT="${PORT:-8080}"
sed -ri "s/^Listen 80\$/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

cd /var/www/html
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache

# Migrasi + seed aman dijalankan berulang (seeder memakai firstOrCreate).
php artisan migrate --force --seed

php artisan storage:link || true
php artisan config:cache
php artisan view:cache

exec "$@"

#!/bin/sh
# Runs each time the container starts. Render's free plan has no persistent disk,
# so the SQLite demo database is created and seeded fresh on every start.
set -e

cd /var/www/html

# Point nginx at the port Render gives us.
sed "s/__PORT__/${PORT:-8080}/" /etc/nginx/nginx.conf.template > /etc/nginx/nginx.conf

# Fresh demo data on every start.
touch database/database.sqlite
php artisan migrate --seed --force

[ -e public/storage ] || php artisan storage:link

# Cache config and views for speed. This reads the environment variables set on Render,
# so it has to run here at start-up, not while the image is built.
php artisan config:cache
php artisan view:cache

# PHP-FPM runs as www-data, so it needs to write to these.
chown -R www-data:www-data storage bootstrap/cache database

php-fpm -D
exec nginx -g 'daemon off;'

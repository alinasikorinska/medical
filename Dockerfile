# Image for running the demo on Render (or any Docker host).
# Three stages keep the final image small: Composer packages, built front-end assets,
# then PHP-FPM + nginx with only what the app needs at runtime.

# ---- 1. PHP packages, without dev tools like PHPUnit --------------------------------
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader
COPY . .
RUN composer dump-autoload --no-dev --optimize --no-scripts

# ---- 2. Front-end assets (Tailwind, Alpine, Flatpickr) via Vite ---------------------
FROM node:20-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
# app.css scans Laravel's pagination views, so the packages need to be here too.
COPY --from=vendor /app/vendor ./vendor
RUN npm run build

# ---- 3. Runtime: PHP 8.3 FPM + nginx -----------------------------------------------
FROM php:8.3-fpm-alpine
RUN apk add --no-cache nginx \
    && docker-php-ext-enable opcache \
    && mkdir -p /run/nginx

WORKDIR /var/www/html
COPY . .
COPY --from=vendor /app/vendor ./vendor
COPY --from=assets /app/public/build ./public/build
COPY docker/nginx.conf.template /etc/nginx/nginx.conf.template
COPY docker/start.sh /usr/local/bin/start
COPY docker/php.ini /usr/local/etc/php/conf.d/app.ini

RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chmod +x /usr/local/bin/start \
    && php artisan package:discover --ansi \
    && chown -R www-data:www-data storage bootstrap/cache database

# Render passes the port in $PORT; 8080 is used when it isn't set.
ENV PORT=8080
EXPOSE 8080

CMD ["start"]

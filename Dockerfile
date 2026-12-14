# Production image for Twinkle Little Star.
# Stage 1 installs PHP dependencies, stage 2 builds the frontend, stage 3 is the
# final image. Node and node_modules never reach the server.

# ---- Stage 1: Composer dependencies (no dev packages) ----
FROM serversideup/php:8.5-fpm-nginx AS vendor
COPY --chown=www-data:www-data composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --no-autoloader --no-scripts --prefer-dist

# ---- Stage 2: build Tailwind/Vite assets ----
FROM node:22-alpine AS assets
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

# ---- Stage 3: final image (nginx + php-fpm, listens on 8080) ----
FROM serversideup/php:8.5-fpm-nginx

USER root
# gd is needed for image processing; pdo_pgsql for PostgreSQL; exif for portrait orientation
RUN install-php-extensions gd pdo_pgsql exif
USER www-data

ENV PHP_OPCACHE_ENABLE=1 \
    PHP_MEMORY_LIMIT=256M \
    PHP_UPLOAD_MAX_FILE_SIZE=6M \
    PHP_POST_MAX_SIZE=26M

COPY --chown=www-data:www-data . /var/www/html
COPY --chown=www-data:www-data --from=vendor /var/www/html/vendor ./vendor
COPY --chown=www-data:www-data --from=assets /app/public/build ./public/build

# Ensure writable storage/cache directories exist for www-data and regenerate optimized autoloader
RUN mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache \
    && composer dump-autoload --optimize --no-dev

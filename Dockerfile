# syntax=docker/dockerfile:1

# ------------------------------------------------------------------------------
# Stage 1: Base PHP 8.4 + extensões necessárias para Laravel 12 / Filament 4
# ------------------------------------------------------------------------------
FROM php:8.4-fpm-alpine AS php-base

RUN apk add --no-cache \
    curl \
    nginx \
    supervisor \
    tzdata

COPY --from=mlocati/php-extension-installer:2 /usr/bin/install-php-extensions /usr/local/bin/

RUN install-php-extensions \
    bcmath \
    exif \
    gd \
    intl \
    opcache \
    pcntl \
    pdo_mysql \
    pdo_pgsql \
    pdo_sqlite \
    redis \
    zip \
    && rm -f /usr/local/bin/install-php-extensions

WORKDIR /var/www/html

# ------------------------------------------------------------------------------
# Stage 2: Dependências PHP (produção, sem dev e sem Composer na imagem final)
# ------------------------------------------------------------------------------
FROM php-base AS vendor

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --no-scripts \
    --no-autoloader

COPY app ./app
COPY database ./database

RUN composer dump-autoload \
    --optimize \
    --classmap-authoritative \
    --no-dev \
    --no-scripts

# ------------------------------------------------------------------------------
# Stage 3: Build de assets frontend (Vite 7 + Tailwind CSS)
# ------------------------------------------------------------------------------
FROM node:22-alpine AS frontend

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js tailwind.config.js postcss.config.js ./
COPY resources ./resources
COPY public ./public
COPY --from=vendor /var/www/html/vendor/laravel/framework/src/Illuminate/Pagination/resources/views ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views

RUN npm run build

# ------------------------------------------------------------------------------
# Stage 4: Imagem final de produção (Nginx + PHP-FPM + Supervisor, non-root)
# ------------------------------------------------------------------------------
FROM php-base AS production

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr

# Configurações de produção do PHP, PHP-FPM, Nginx e Supervisor
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"
COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-production.ini
COPY docker/php/zz-docker.conf /usr/local/etc/php-fpm.d/zz-docker.conf
COPY docker/nginx/nginx.conf /etc/nginx/nginx.conf
COPY docker/nginx/default.conf /etc/nginx/http.d/default.conf
COPY docker/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY --chmod=755 docker/entrypoint.sh /usr/local/bin/entrypoint.sh

# Código da aplicação + vendor + assets compilados
COPY --chown=www-data:www-data . .
COPY --from=vendor --chown=www-data:www-data /var/www/html/vendor ./vendor
COPY --from=frontend --chown=www-data:www-data /app/public/build ./public/build

# Diretórios graváveis, limpeza de caches antigos e descoberta de pacotes
RUN rm -rf docker Dockerfile .dockerignore \
    && rm -f bootstrap/cache/*.php \
    && mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache \
        /var/lib/nginx/tmp \
        /var/log/nginx \
        /run/nginx \
    && chown -R www-data:www-data \
        storage \
        bootstrap/cache \
        /var/lib/nginx \
        /var/log/nginx \
        /run/nginx \
    && chmod -R 775 storage bootstrap/cache

USER www-data

RUN php artisan package:discover --ansi

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=15s --retries=3 \
    CMD curl -fsS http://127.0.0.1:8080/up || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

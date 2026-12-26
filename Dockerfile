# ============================================================
# NBTech — Production Dockerfile
# Multi-stage build optimised for Dokploy/Nixpacks/mini PC
# ============================================================

# ---- Stage 1: PHP dependencies ----
FROM php:8.4-fpm-alpine AS vendor

RUN apk add --no-cache \
    postgresql-dev \
    libzip-dev \
    unzip \
    git \
    && docker-php-ext-install pdo_pgsql zip exif

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-interaction \
    --no-dev \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts

# ---- Stage 2: Node build ----
FROM node:22-alpine AS node

WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js ./
COPY resources/ ./resources/
RUN npm run build

# ---- Stage 3: Runtime ----
FROM php:8.4-fpm-alpine AS runtime

RUN apk add --no-cache \
    postgresql-dev \
    libzip-dev \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    unzip \
    nginx \
    supervisor \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql zip exif gd

# Nginx config + security headers snippet
COPY deploy/nginx/security-headers.conf /etc/nginx/snippets/security-headers.conf
COPY deploy/nginx/default.conf /etc/nginx/http.d/default.conf

# Supervisor config
COPY deploy/supervisor/supervisord.conf /etc/supervisor/conf.d/supervisord.conf

# PHP runtime config (upload limits, opcache, etc.)
COPY docker/php.ini /usr/local/etc/php/conf.d/zz-app.ini

WORKDIR /var/www/html

# Copy vendor and built assets from previous stages
COPY --from=vendor /app/vendor ./vendor
COPY --from=node /app/public/build ./public/build

# Copy application source
COPY . .

# Entrypoint: caches config at runtime (with real env), creates storage link, optional migrations
COPY docker/entrypoint.sh /usr/local/bin/nbtech-entrypoint
RUN chmod +x /usr/local/bin/nbtech-entrypoint \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 80

HEALTHCHECK --interval=30s --timeout=5s --start-period=30s --retries=3 \
    CMD wget -q -O /dev/null http://127.0.0.1/up || exit 1

CMD ["/usr/local/bin/nbtech-entrypoint"]

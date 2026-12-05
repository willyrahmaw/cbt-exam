# Stage 1: Build Frontend Assets (Tailwind v4, Vite, KaTeX, SweetAlert2)
FROM node:22-alpine AS frontend
WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY resources resources
COPY public public
COPY vite.config.js ./
RUN npm run build

# Stage 2: Install Composer Dependencies (Production)
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader --no-scripts --ignore-platform-req=ext-gd

# Stage 3: PHP 8.4 FPM Application Runtime (>= 8.4.1 sesuai composer.lock)
FROM php:8.4-fpm-alpine AS app
WORKDIR /app

RUN apk add --no-cache \
    netcat-openbsd \
    libpng-dev \
    libjpeg-turbo-dev \
    libwebp-dev \
    freetype-dev \
    libzip-dev \
    icu-dev \
    oniguruma-dev \
    $PHPIZE_DEPS \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo_mysql mbstring gd zip bcmath intl opcache pcntl \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && apk del $PHPIZE_DEPS

COPY docker/php/php.ini /usr/local/etc/php/conf.d/99-cbt.ini
COPY docker/php/www.conf /usr/local/etc/php-fpm.d/zz-cbt.conf

COPY . /app
COPY --from=vendor /app/vendor /app/vendor
COPY --from=frontend /app/public/build /app/public/build
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && rm -f /app/bootstrap/cache/*.php \
    && php /app/artisan package:discover --ansi --no-interaction \
    && chown -R www-data:www-data /app/storage /app/bootstrap/cache

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["php-fpm"]

# Stage 4: Nginx Web Server with Baked Static Assets
FROM nginx:1.27-alpine AS web
WORKDIR /app
COPY docker/nginx/default.conf /etc/nginx/conf.d/default.conf
COPY --from=app /app/public /app/public

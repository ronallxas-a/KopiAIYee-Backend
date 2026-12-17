FROM php:8.4-apache

# System dependencies and PHP extensions for Laravel + MySQL
RUN apt-get update && apt-get install -y --no-install-recommends \
        ca-certificates \
        git \
        libzip-dev \
        unzip \
    && docker-php-ext-install -j$(nproc) pdo_mysql bcmath opcache zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

ENV PORT=10000
ENV LOG_CHANNEL=stderr
ENV COMPOSER_ALLOW_SUPERUSER=1

# Configure PHP production defaults and Apache for Laravel /public + Render's dynamic $PORT
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf '%s\n' \
        'upload_max_filesize=10M' \
        'post_max_size=12M' \
        > "$PHP_INI_DIR/conf.d/uploads.ini" \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/000-default.conf \
    && sed -ri 's/^Listen 80$/Listen ${PORT}/' /etc/apache2/ports.conf \
    && sed -ri 's/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/' /etc/apache2/sites-available/000-default.conf \
    && printf '%s\n' \
        'ServerName localhost' \
        'ServerTokens Prod' \
        'ServerSignature Off' \
        '<Directory /var/www/html/public>' \
        '    Options -Indexes +FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' \
        > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel

WORKDIR /var/www/html

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader

COPY . .

RUN rm -f bootstrap/cache/*.php \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public/menus bootstrap/cache \
    && composer dump-autoload --optimize --no-dev \
    && php artisan view:cache \
    && chown -R www-data:www-data storage bootstrap/cache

EXPOSE 10000

# Closure routes prevent route:cache; cache config at boot so Render env vars are applied
CMD ["sh", "-c", "set -e; export PORT=\"${PORT:-10000}\"; mkdir -p storage/app/public/menus; chown -R www-data:www-data storage/app/public; php artisan storage:link --force >/dev/null 2>&1 || true; php artisan config:cache; exec apache2-foreground"]

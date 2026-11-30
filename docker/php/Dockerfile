# PHP-FPM for the Acme Expenses API: the extensions the SDK and the Redis cache need, Composer for `composer install`.
FROM php:8.5-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip libzip-dev \
    && pecl install redis \
    && docker-php-ext-enable redis \
    && docker-php-ext-install opcache \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# A response with no content says no Content-Type, and errors never reach the client (public/index.php sets both).
RUN { echo 'display_errors=Off'; echo 'error_reporting=E_ALL'; echo 'default_mimetype='; } > /usr/local/etc/php/conf.d/acme.ini

WORKDIR /srv/acme-api

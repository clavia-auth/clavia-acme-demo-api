# PHP-FPM for the Acme Expenses API: the extensions the SDK and the Redis cache need, Composer for `composer install`.
FROM php:8.5-fpm

# docker-php-extension-installer picks the phpredis release that builds on this PHP and installs the build tools it
# needs and removes them again; a bare `pecl install redis` leaves no .so (make: install-modules) when it does not.
ADD --chmod=0755 https://github.com/mlocati/docker-php-extension-installer/releases/latest/download/install-php-extensions /usr/local/bin/
RUN apt-get update \
    && apt-get install -y --no-install-recommends git unzip \
    && rm -rf /var/lib/apt/lists/* \
    && install-php-extensions redis opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# A response with no content says no Content-Type, and errors never reach the client (public/index.php sets both).
RUN { echo 'display_errors=Off'; echo 'error_reporting=E_ALL'; echo 'default_mimetype='; } > /usr/local/etc/php/conf.d/acme.ini

WORKDIR /srv/acme-api

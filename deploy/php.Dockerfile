# Image PHP de développement et de build (PHP 8.5 + extensions du projet + Composer)
FROM php:8.5-cli
COPY --from=mlocati/php-extension-installer /usr/bin/install-php-extensions /usr/local/bin/
RUN install-php-extensions pdo_mysql pdo_sqlite intl gd zip opcache
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

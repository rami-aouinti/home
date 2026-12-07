FROM composer:2 AS composer
FROM php:8.4-apache
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader && mkdir -p var && chown -R www-data:www-data var
COPY apache.conf /etc/apache2/sites-available/000-default.conf
ENV APP_ENV=prod APP_DEBUG=0

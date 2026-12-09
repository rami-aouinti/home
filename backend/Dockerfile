FROM composer:2 AS composer
FROM php:8.4-apache
RUN apt-get update && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libonig-dev libxml2-dev unzip && docker-php-ext-configure gd --with-jpeg --with-webp && docker-php-ext-install pdo_mysql gd mbstring && a2enmod rewrite headers && rm -rf /var/lib/apt/lists/*
COPY media.ini /usr/local/etc/php/conf.d/portfolio-media.ini
COPY --from=composer /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
COPY . .
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader && mkdir -p var/media var/cv var/private-vault && chown -R www-data:www-data var && chmod 0700 var/private-vault
COPY apache.conf /etc/apache2/sites-available/000-default.conf
COPY apache-mpm.conf /etc/apache2/conf-enabled/portfolio-mpm.conf
ENV APP_ENV=prod APP_DEBUG=0

FROM php:5.6-apache

# Extension umum yang sering dibutuhkan project PHP lama
RUN sed -i s/deb.debian.org/archive.debian.org/g /etc/apt/sources.list \
    && sed -i s/security.debian.org/archive.debian.org/g /etc/apt/sources.list \
    && sed -i s/stretch-updates/stretch/g /etc/apt/sources.list \
    && apt-get update -o Acquire::Check-Valid-Until=false \
    && apt-get install -y --allow-unauthenticated libzip-dev zlib1g-dev \
    && docker-php-ext-install mysql mysqli pdo pdo_mysql mbstring calendar zip \
    && a2enmod rewrite

COPY docker/php.ini /usr/local/etc/php/conf.d/legacy.ini

COPY . /var/www/html/

WORKDIR /var/www/html

# Sesuaikan permission kalau perlu
RUN chown -R www-data:www-data /var/www/html

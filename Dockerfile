FROM php:8.2-apache

# GD (CAPTCHA), SOAP සහ Database extensions install කිරීම
RUN apt-get update && apt-get install -y --no-install-recommends \
    libfreetype6-dev \
    libjpeg62-turbo-dev \
    libpng-dev \
    libxml2-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) gd pdo pdo_mysql mysqli soap \
    && rm -rf /var/lib/apt/lists/*

# Apache mod_rewrite Active කිරීම
RUN a2enmod rewrite

# Apache Permission Fix (403 Forbidden ඉවත් කිරීමට)
RUN printf '<Directory /var/www/html/>\n    Options Indexes FollowSymLinks\n    AllowOverride All\n    Require all granted\n</Directory>\n' \
    > /etc/apache2/conf-available/override-permissions.conf \
    && a2enconf override-permissions

# OpenShift non-root compatibility සඳහා Apache port 8080 සහ ServerName සැකසීම
RUN sed -i 's/Listen 80/Listen 8080/g' /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8080>/g' /etc/apache2/sites-available/*.conf \
    && echo "ServerName localhost" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Project එක COPY කිරීම
COPY . /var/www/html/

# Permissions සකස් කිරීම (Local www-data + OpenShift root-group non-root UID)
RUN mkdir -p /var/log/apache2 /var/run/apache2 \
    && chown -R www-data:www-data /var/www/html /var/log/apache2 /var/run/apache2 /etc/apache2 \
    && chgrp -R 0 /var/www/html /var/log/apache2 /var/run/apache2 /etc/apache2 \
    && chmod -R g+rwX /var/www/html /var/log/apache2 /var/run/apache2 /etc/apache2

EXPOSE 8080
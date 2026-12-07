FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends libpq-dev libcurl4-openssl-dev libonig-dev \
    && docker-php-ext-install pdo_pgsql curl mbstring \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /var/www/html
COPY public/ /var/www/html/
COPY src/ /var/www/src/
COPY .htaccess /var/www/html/.htaccess
RUN chown -R www-data:www-data /var/www/html /var/www/src

ENV APACHE_DOCUMENT_ROOT=/var/www/html
ENV PORT=10000
RUN sed -i 's/Listen 80/Listen 10000/' /etc/apache2/ports.conf \
    && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:10000>/' /etc/apache2/sites-available/000-default.conf
EXPOSE 10000

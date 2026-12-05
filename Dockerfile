FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev libicu-dev libzip-dev unzip \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring intl zip \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf \
    && a2enmod rewrite headers \
    && printf 'upload_max_filesize=4M\npost_max_size=8M\nexpose_php=Off\nmemory_limit=192M\n' > /usr/local/etc/php/conf.d/shop.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/tienda

COPY tienda/composer.json tienda/composer.lock ./
RUN composer install --no-dev --no-scripts --prefer-dist --no-interaction --no-progress --optimize-autoloader
COPY tienda/ ./
RUN composer dump-autoload --no-dev --optimize --no-interaction \
    && php artisan filament:assets --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache \
    && sed -i 's@/var/www/html@/var/www/tienda/public@g' /etc/apache2/sites-available/000-default.conf \
    && printf '<Directory /var/www/tienda/public>\nAllowOverride All\nRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/shop.conf \
    && a2enconf shop \
    && printf 'StartServers 1\nMinSpareServers 1\nMaxSpareServers 2\nMaxRequestWorkers 6\nMaxConnectionsPerChild 500\n' > /etc/apache2/conf-available/shop-workers.conf \
    && a2enconf shop-workers
COPY deploy/start.sh /usr/local/bin/garras-start

ENV PORT=8080
EXPOSE 8080

CMD ["sh", "/usr/local/bin/garras-start"]

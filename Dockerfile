FROM php:8.2-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libonig-dev \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql mbstring \
    && rm -rf /var/lib/apt/lists/* \
    && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && sed -i 's/AllowOverride None/AllowOverride All/g' /etc/apache2/apache2.conf

WORKDIR /var/www/html

COPY index.php config.php .htaccess ./
COPY app/ app/
COPY assets/ assets/
COPY sql/ sql/
COPY tools/instalar_sistema.php tools/instalar_comercio.php tools/crear_usuario.php tools/
COPY deploy/start.sh /usr/local/bin/garras-start

ENV PORT=8080
EXPOSE 8080

CMD ["sh", "/usr/local/bin/garras-start"]

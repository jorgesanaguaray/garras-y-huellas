#!/bin/sh
set -eu

port="${PORT:-8080}"
case "$port" in
    ''|0*|*[!0-9]*)
        printf '%s\n' 'PORT debe ser un entero entre 1 y 65535.' >&2
        exit 1
        ;;
esac
if [ "${#port}" -gt 5 ] || [ "$port" -gt 65535 ]; then
    printf '%s\n' 'PORT debe ser un entero entre 1 y 65535.' >&2
    exit 1
fi

printf 'Listen %s\n' "$port" > /etc/apache2/ports.conf
sed -i -E "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${port}>/" \
    /etc/apache2/sites-available/000-default.conf

setup_log="$(mktemp)"
trap 'rm -f "$setup_log"' EXIT
attempt=1
until php artisan shop:install --no-interaction > "$setup_log" 2>&1; do
    if [ "$attempt" -ge 15 ]; then
        cat "$setup_log" >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 2
done

php artisan storage:link --force --no-interaction > /dev/null 2>&1 || true
php artisan config:cache --no-interaction
php artisan view:cache --no-interaction
chown -R www-data:www-data storage bootstrap/cache

# El trabajador solo se necesita cuando el propietario activa los correos.
if [ "${SHOP_MAIL_ENABLED:-false}" = 'true' ]; then
    php artisan queue:work --sleep=5 --tries=3 --timeout=60 &
fi

rm -f "$setup_log"
trap - EXIT
exec apache2-foreground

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
until php tools/instalar_sistema.php > "$setup_log" 2>&1; do
    if [ "$attempt" -ge 15 ]; then
        cat "$setup_log" >&2
        exit 1
    fi
    attempt=$((attempt + 1))
    sleep 2
done

if [ "${VET_SETUP_ON_START:-0}" = '1' ]; then
    if ! php tools/crear_usuario.php > "$setup_log" 2>&1; then
        cat "$setup_log" >&2
        exit 1
    fi
fi

rm -f "$setup_log"
trap - EXIT
exec apache2-foreground

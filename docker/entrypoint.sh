#!/bin/sh
set -eu

if [ -z "${APP_KEY:-}" ]; then
    echo "ERRO: APP_KEY não está definido. Define APP_KEY nas variáveis de ambiente do contentor." >&2
    exit 1
fi

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

php artisan storage:link --force >/dev/null 2>&1 || true

# Cache de config/rotas/views/eventos feito em runtime, já com as variáveis reais.
php artisan optimize

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true

if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
    php artisan migrate --force
fi

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf

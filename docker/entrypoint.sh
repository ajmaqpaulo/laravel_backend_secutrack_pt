#!/usr/bin/env bash
set -e

# Esperar a que SQL Server este listo (max 60s).
if [ -n "$DB_HOST" ]; then
    echo "[entrypoint] esperando a SQL Server en $DB_HOST:${DB_PORT:-1433} ..."
    for i in $(seq 1 60); do
        if (echo > /dev/tcp/$DB_HOST/${DB_PORT:-1433}) 2>/dev/null; then
            echo "[entrypoint] SQL Server responde."
            break
        fi
        sleep 1
    done
fi

# Generar APP_KEY si esta vacio.
if [ -z "$(php artisan tinker --execute 'echo config(\"app.key\") ?? \"\";' 2>/dev/null)" ]; then
    php artisan key:generate --force --no-ansi || true
fi

# Migrate + seed solo si SEED_ON_BOOT esta seteado (no en produccion seria).
php artisan migrate --force --no-ansi
if [ "${SEED_ON_BOOT:-false}" = "true" ]; then
    php artisan db:seed --force --no-ansi
fi

# Cache de configuracion + rutas en arranque.
php artisan config:cache --no-ansi
php artisan route:cache --no-ansi

# Delegar a supervisord (que mantiene nginx + php-fpm en foreground).
exec "$@"

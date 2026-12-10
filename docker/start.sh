#!/usr/bin/env bash
set -euo pipefail

cd /app

# Ensure writable directories exist (especially when Railway Volume is mounted at /app/public/uploads)
mkdir -p storage/framework/sessions \
         storage/framework/views \
         storage/framework/cache \
         storage/logs \
         storage/app/backups \
         public/uploads/avatars \
         public/uploads/branding \
         public/uploads/products \
         public/uploads/receipts \
         public/uploads/tickets

chmod -R 775 storage bootstrap/cache public/uploads || true

# Map Railway built-in MySQL & domain variables if standard Laravel DB_* / APP_URL vars are unset
export DB_CONNECTION="${DB_CONNECTION:-mysql}"
if [ -z "${DB_URL:-}" ] && [ -n "${MYSQL_URL:-}" ]; then
    export DB_URL="${MYSQL_URL}"
fi
if [ -z "${DB_HOST:-}" ] && [ -n "${MYSQLHOST:-}" ]; then
    export DB_HOST="${MYSQLHOST}"
fi
if [ -z "${DB_PORT:-}" ] && [ -n "${MYSQLPORT:-}" ]; then
    export DB_PORT="${MYSQLPORT}"
fi
if [ -z "${DB_DATABASE:-}" ] && [ -n "${MYSQLDATABASE:-}" ]; then
    export DB_DATABASE="${MYSQLDATABASE}"
fi
if [ -z "${DB_USERNAME:-}" ] && [ -n "${MYSQLUSER:-}" ]; then
    export DB_USERNAME="${MYSQLUSER}"
fi
if [ -z "${DB_PASSWORD:-}" ] && [ -n "${MYSQLPASSWORD:-}" ]; then
    export DB_PASSWORD="${MYSQLPASSWORD}"
fi
if [ -z "${APP_URL:-}" ] && [ -n "${RAILWAY_PUBLIC_DOMAIN:-}" ]; then
    export APP_URL="https://${RAILWAY_PUBLIC_DOMAIN}"
fi

# Never shadow Railway environment variables with a blank .env.example; generate .env only if APP_KEY is absent
if [ -n "${APP_KEY:-}" ]; then
    rm -f .env
else
    if [ ! -f .env ]; then
        cp .env.example .env
    fi
    php artisan key:generate --force --no-interaction
fi

php artisan optimize:clear || true

# Wait up to 30s for Railway MySQL service to accept connections, then migrate & seed defaults cleanly
echo "[BizPilot] Waiting for database..."
for i in $(seq 1 15); do
    if php artisan migrate --force --no-interaction; then
        echo "[BizPilot] Database migrations complete."
        break
    fi
    echo "[BizPilot] Retry $i/15 in 2s..."
    sleep 2
done

# Safe idempotent seed (skips automatically once admin@gmail.com exists)
php artisan db:seed --force --no-interaction || true

echo "[BizPilot] Starting HTTP server on port ${PORT:-8080}..."
export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}" --no-reload

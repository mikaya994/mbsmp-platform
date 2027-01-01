#!/bin/sh
set -e

PORT="${PORT:-8080}"
mkdir -p /etc/apache2/sites-available

cat > /etc/apache2/sites-available/000-default.conf <<EOF
<VirtualHost *:${PORT}>
    DocumentRoot /var/www/html/public
    <Directory /var/www/html/public>
        Options FollowSymLinks
        AllowOverride All
        Require all granted
        DirectoryIndex index.php
    </Directory>
    ErrorLog /proc/self/fd/2
    CustomLog /proc/self/fd/1 combined
</VirtualHost>
EOF

echo "Listen ${PORT}" > /etc/apache2/ports.conf

# Hosting defaults when the platform does not supply them.
export DB_CONNECTION="${DB_CONNECTION:-sqlite}"
export DB_DATABASE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
export APP_ENV="${APP_ENV:-production}"
export APP_DEBUG="${APP_DEBUG:-false}"
export DEMO_MODE="${DEMO_MODE:-false}"
export SESSION_DRIVER="${SESSION_DRIVER:-file}"
export CACHE_DRIVER="${CACHE_DRIVER:-file}"
export QUEUE_CONNECTION="${QUEUE_CONNECTION:-sync}"
export LOG_CHANNEL="${LOG_CHANNEL:-stderr}"
# Fallback key keeps first boot working even if APP_KEY is not set on the host.
export APP_KEY="${APP_KEY:-base64:TwM61+EoQDfAM/NU5ZbbywIgzkI/eN5pqiLtgi6IxmM=}"
if [ -z "${APP_URL:-}" ]; then
    export APP_URL="http://localhost:${PORT}"
fi
export SESSION_SECURE_COOKIE="${SESSION_SECURE_COOKIE:-false}"

mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads
if [ "${DB_CONNECTION}" = "sqlite" ]; then
    mkdir -p "$(dirname "${DB_DATABASE}")"
    [ -f "${DB_DATABASE}" ] || touch "${DB_DATABASE}"
fi
chown -R www-data:www-data storage bootstrap/cache public/uploads
if [ "${DB_CONNECTION}" = "sqlite" ]; then
    chown -R www-data:www-data "$(dirname "${DB_DATABASE}")"
fi

run_as_www() {
    su -s /bin/sh www-data -c "cd /var/www/html && $1"
}

# Fresh database file → migrate and seed the production dataset; existing → apply new migrations only.
if [ "${DB_CONNECTION}" = "sqlite" ] && [ ! -s "${DB_DATABASE}" ]; then
    echo "[entrypoint] Fresh SQLite database: migrating and seeding production data..."
    run_as_www "php artisan migrate:fresh --seed --force"
else
    echo "[entrypoint] Running pending migrations..."
    run_as_www "php artisan migrate --force"
fi
if [ "${APP_ENV}" = "production" ]; then
    # Idempotent: cleans any leftover sample records and makes sure the owner account exists.
    run_as_www "php artisan db:seed --class=ProductionSeeder --force"
fi

# Cache configuration/views for speed (safe with runtime env in this container).
run_as_www "php artisan config:clear" || true
run_as_www "php artisan view:clear" || true

echo "[entrypoint] Starting Apache on port ${PORT} (APP_URL=${APP_URL}, DEMO_MODE=${DEMO_MODE})..."
exec apache2-foreground

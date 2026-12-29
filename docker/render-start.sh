#!/usr/bin/env bash
set -e

PORT="${PORT:-10000}"

# Normalize APP_KEY so Render's generateValue always matches Laravel's AES-256-CBC (32-byte) requirement
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="$(php -r 'echo "base64:".base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Configure Apache to listen on Render's dynamic $PORT
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure SQLite DB file exists when using sqlite driver
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_FILE="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_FILE")"
    touch "$DB_FILE"
    chown www-data:www-data "$DB_FILE"
    chmod 664 "$DB_FILE"
fi

# Ensure writable storage
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

# Run additive migrations
php artisan migrate --force

# Seed initial demo school only if schools table is empty
SCHOOL_COUNT=$(php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
try { echo \App\Models\School::count(); } catch (\Throwable $e) { echo 0; }
')

if [ "${SCHOOL_COUNT:-0}" = "0" ]; then
    SEEDER="${DEMO_SEEDER:-PilotKediriSeeder}"
    echo "Seeding initial data using ${SEEDER}..."
    php artisan db:seed --class="${SEEDER}" --force
fi

# Cache Laravel config & views for snappy performance
php artisan config:cache
php artisan view:cache

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground

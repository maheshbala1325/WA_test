#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

PORT="${PORT:-8080}"

# Bind Apache to Railway's injected PORT
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure runtime directories (including mounted Railway Volumes) exist and are writable
mkdir -p \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache

# Wait briefly for MySQL service to become reachable
echo "Waiting for database connection..."
for i in $(seq 1 30); do
    if php -r '
        $host = getenv("DB_HOST") ?: getenv("MYSQLHOST") ?: "mysql.railway.internal";
        $port = getenv("DB_PORT") ?: getenv("MYSQLPORT") ?: "3306";
        $db   = getenv("DB_DATABASE") ?: getenv("MYSQLDATABASE") ?: "railway";
        $user = getenv("DB_USERNAME") ?: getenv("MYSQLUSER") ?: "root";
        $pass = getenv("DB_PASSWORD") ?: getenv("MYSQLPASSWORD") ?: "";
        $dsn  = "mysql:host={$host};port={$port};dbname={$db}";
        try {
            new PDO($dsn, $user, $pass, [PDO::ATTR_TIMEOUT => 3]);
            exit(0);
        } catch (Throwable $e) {
            fwrite(STDERR, $e->getMessage() . "\n");
            exit(1);
        }
    '; then
        echo "Database connection established."
        break
    fi

    if [ "$i" -eq 30 ]; then
        echo "Database connection timed out after 30 attempts."
        exit 1
    fi

    sleep 2
done

# Ensure public/storage symlink points to storage/app/public
php artisan storage:link --force || true

# Run pending database migrations
php artisan migrate --force --no-interaction

# Run central multi-tenancy migrations (super_admins, tenants, tenant_domains, central queue tables)
php artisan migrate --database=central --path=database/migrations/central --force --no-interaction

# Run pending migrations across any provisioned tenant databases
php artisan tenants:migrate || echo "Warning: one or more tenant migrations failed; check Super Admin portal."

# Optionally bootstrap/update Super Admin when SUPER_ADMIN_EMAIL and SUPER_ADMIN_PASSWORD are provided
if [ -n "${SUPER_ADMIN_EMAIL:-}" ] && [ -n "${SUPER_ADMIN_PASSWORD:-}" ]; then
    php artisan super-admin:create \
        --name="${SUPER_ADMIN_NAME:-Super Admin}" \
        --email="${SUPER_ADMIN_EMAIL}" \
        --password="${SUPER_ADMIN_PASSWORD}"
fi

# Seed initial admin user & CRM defaults only when users table is empty
USER_COUNT=$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo (int) Illuminate\Support\Facades\DB::table("users")->count();
')

if [ "${USER_COUNT}" -eq 0 ]; then
    echo "Empty database detected; running initial seeders..."
    php artisan db:seed --force --no-interaction
fi

# Mark installation complete so CanInstall middleware allows immediate access
touch storage/installed
chown www-data:www-data storage/installed

# Warm Blade view cache without caching config (preserves runtime env() lookups)
php artisan view:cache || true

# Ensure only mpm_prefork is enabled (required by mod_php)
rm -f /etc/apache2/mods-enabled/mpm_event.* /etc/apache2/mods-enabled/mpm_worker.*
a2enmod mpm_prefork >/dev/null 2>&1 || true

echo "Starting Apache on port ${PORT}..."
exec apache2-foreground

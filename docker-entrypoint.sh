#!/usr/bin/env bash
set -e

export DB_URL="${DB_URL:-${DATABASE_URL:-}}"
PORT="${PORT:-8080}"
sed -ri "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/" /etc/apache2/sites-available/000-default.conf

if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    touch database/database.sqlite
    chown www-data:www-data database/database.sqlite
fi

php artisan package:discover --ansi || true
php artisan storage:link --force || true
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache

if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
    php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        App\Models\User::updateOrCreate(
            ["email" => getenv("ADMIN_EMAIL")],
            ["name" => getenv("ADMIN_NAME") ?: "Admin", "password" => Illuminate\Support\Facades\Hash::make(getenv("ADMIN_PASSWORD"))]
        );
    '
fi

chown -R www-data:www-data storage bootstrap/cache database

exec apache2-foreground

#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/storage/logs /var/www/html/storage/cache /var/www/html/public/uploads/products
chown -R www-data:www-data /var/www/html/storage /var/www/html/public/uploads

if [ -n "${DB_HOST:-}" ]; then
    echo "Running database migrations against ${DB_HOST}:${DB_PORT:-3306}/${DB_DATABASE:-ecommerce_db}..."
    php /var/www/html/database/migrate.php

    USER_COUNT=$(php -r '
        require "/var/www/html/bootstrap/app.php";
        $row = \App\Core\Database::fetch("SELECT COUNT(*) AS cnt FROM users");
        echo (int) ($row["cnt"] ?? 0);
    ')
    if [ "${USER_COUNT}" = "0" ]; then
        echo "Empty users table detected; running seeders..."
        php /var/www/html/database/seed.php
    fi
fi

exec apache2-foreground

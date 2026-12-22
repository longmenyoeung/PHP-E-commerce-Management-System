#!/usr/bin/env bash
set -e

PORT="${PORT:-80}"
sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

mkdir -p /var/www/html/storage/logs /var/www/html/storage/cache/login_attempts /var/www/html/public/uploads/products
chown -R www-data:www-data /var/www/html/storage /var/www/html/public/uploads

if [ -n "${DB_HOST:-}" ]; then
    echo "Initializing SQL schema and sample data on ${DB_HOST}:${DB_PORT:-3306}/${DB_DATABASE:-ecommerce_db}..."
    php /var/www/html/sql/setup.php
fi

exec apache2-foreground

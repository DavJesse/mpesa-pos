#!/bin/sh
set -eu

PORT="${PORT:-10000}"

# Inject runtime Render PORT into Nginx vhost configuration
sed "s/__PORT__/${PORT}/g" /etc/nginx/http.d/default.conf.template > /etc/nginx/http.d/default.conf

# Ensure writable Laravel runtime directories exist
mkdir -p \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R ug+rwx /var/www/html/storage /var/www/html/bootstrap/cache

# Warm Laravel caches using Render's runtime environment variables.
# route:cache is intentionally omitted because routes/web.php and routes/api.php use closures.
# Migrations are intentionally NOT run automatically on container startup.
php /var/www/html/artisan config:clear || true
php /var/www/html/artisan route:clear || true
php /var/www/html/artisan view:clear || true
php /var/www/html/artisan config:cache
php /var/www/html/artisan view:cache

exec /usr/bin/supervisord -c /etc/supervisord.render.conf

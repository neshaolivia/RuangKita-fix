#!/bin/sh
set -e
cd /var/www/html
runuser -u www-data -- php artisan package:discover --ansi
runuser -u www-data -- php artisan migrate --force
runuser -u www-data -- php artisan db:seed --force
exec "$@"

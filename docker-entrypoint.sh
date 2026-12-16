#!/bin/sh
set -e
php artisan package:discover --ansi
php artisan migrate:fresh --seed --force
php artisan coins:refresh || true   # hanya untuk CoinWatch
exec php artisan serve --host=0.0.0.0 --port=${PORT:-10000}
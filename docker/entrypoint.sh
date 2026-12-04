#!/bin/sh
set -e
cd /var/www/html

# پوشه‌ها روی volume ممکن است خالی باشند
mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs storage/app public/uploads
chown -R www-data:www-data storage bootstrap/cache public/uploads

if [ -z "$APP_KEY" ]; then
  echo "!! APP_KEY خالی است — در تب Environment داکپلوی بگذارید." >&2
  exit 1
fi

echo "منتظر دیتابیس ${DB_HOST}:${DB_PORT} ..."
i=0
until php -r 'try{new PDO("mysql:host=".getenv("DB_HOST").";port=".getenv("DB_PORT"),getenv("DB_USERNAME"),getenv("DB_PASSWORD"));exit(0);}catch(Throwable $e){exit(1);}'; do
  i=$((i+1)); [ "$i" -ge 60 ] && { echo "!! دیتابیس بالا نیامد" >&2; exit 1; }
  sleep 2
done

php artisan config:clear   # تنظیمات تازه‌ی Environment حتی بعد از ری‌استارت ساده هم اعمال شود
php artisan migrate --force
php artisan quadra:install --demo-if-empty   # اجرای دوباره امن است؛ در حالت نمایشی باشگاه خالی با داده‌ی نمونه پر می‌شود
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec "$@"

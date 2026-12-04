# ===== QUADRA — یک ایمیج: لاراول + خروجی React روی Apache =====

# ---- ۱) build فرانت‌اند (خروجی مستقیم به backend/public می‌رود) ----
FROM node:20-alpine AS frontend
WORKDIR /app/frontend
COPY frontend/package.json frontend/package-lock.json ./
RUN npm ci --no-audit --no-fund
COPY frontend/ ./
COPY backend/public/ /app/backend/public/
RUN npm run build

# ---- ۲) وابستگی‌های PHP ----
FROM composer:2 AS vendor
WORKDIR /app
COPY backend/composer.json backend/composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist --ignore-platform-reqs
COPY backend/ ./
RUN composer dump-autoload --optimize --no-dev --classmap-authoritative --no-scripts

# ---- ۳) ایمیج نهایی ----
FROM php:8.4-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip mariadb-client \
 && docker-php-ext-install pdo_mysql intl zip opcache \
 && a2enmod rewrite headers \
 && rm -rf /var/lib/apt/lists/*

ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
 && printf '<Directory /var/www/html/public>\n  AllowOverride All\n</Directory>\nServerName localhost\n' > /etc/apache2/conf-available/quadra.conf \
 && a2enconf quadra \
 && { echo 'opcache.enable=1'; echo 'opcache.validate_timestamps=0'; echo 'opcache.memory_consumption=128'; } > /usr/local/etc/php/conf.d/opcache.ini \
 && { echo 'upload_max_filesize=20M'; echo 'post_max_size=24M'; echo 'memory_limit=256M'; } > /usr/local/etc/php/conf.d/quadra.ini

WORKDIR /var/www/html
COPY --from=vendor /app/ ./
COPY --from=frontend /app/backend/public/ ./public/
COPY docker/entrypoint.sh /usr/local/bin/quadra-entrypoint
# خط آخر: اگر نسخه‌ی PHP با composer.lock نخواند، همین‌جا build خطا بدهد (نه کانتینر در حلقه‌ی ری‌استارت)
RUN sed -i 's/\r$//' /usr/local/bin/quadra-entrypoint \
 && chmod +x /usr/local/bin/quadra-entrypoint \
 && rm -f .env \
 && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads \
 && chown -R www-data:www-data storage bootstrap/cache public/uploads \
 && php -r 'require "vendor/autoload.php"; echo "PHP ".PHP_VERSION." OK\n";'

EXPOSE 80
ENTRYPOINT ["quadra-entrypoint"]
CMD ["apache2-foreground"]

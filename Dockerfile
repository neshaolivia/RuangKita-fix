# =====================================================================
# Stage 1: dependency Composer LENGKAP (dengan dev) -> dipakai stage test
# =====================================================================
FROM composer:2 AS vendor-dev
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-interaction --prefer-dist --no-scripts --no-autoloader --ignore-platform-reqs

# =====================================================================
# Stage 2: dependency Composer PRODUKSI (tanpa dev) -> dipakai image final
# =====================================================================
FROM composer:2 AS vendor-prod
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-interaction --prefer-dist --no-scripts --no-autoloader --ignore-platform-reqs

# =====================================================================
# Stage 3: test. Build GAGAL bila ada test yang gagal (quality gate).
#   docker build --target test -t <user>/ruangkita:test .
# =====================================================================
FROM php:8.3-cli AS test
WORKDIR /app
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor-dev /app/vendor ./vendor
COPY . .
# .env hanya ada di stage test ini (stage production tidak memilikinya)
RUN cp .env.example .env \
    && composer dump-autoload --optimize --no-scripts \
    && APP_KEY=base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA= php artisan package:discover --ansi \
    && php artisan test

# =====================================================================
# Stage 4: production (PHP 8.3 + Apache). Stage terakhir = target default.
# =====================================================================
FROM php:8.3-apache AS production
RUN apt-get update \
    && apt-get install -y --no-install-recommends curl \
    && rm -rf /var/lib/apt/lists/* \
    && docker-php-ext-install pdo_mysql \
    && a2enmod rewrite \
    && sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!/var/www/!/var/www/html/public!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && sed -ri 's/AllowOverride None/AllowOverride All/' /etc/apache2/apache2.conf
WORKDIR /var/www/html
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY --from=vendor-prod /app/vendor ./vendor
COPY . .
COPY scripts/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN composer dump-autoload --optimize --no-dev --no-scripts \
    && rm -f /usr/bin/composer \
    && sed -i 's/\r$//' /usr/local/bin/entrypoint.sh \
    && chmod +x /usr/local/bin/entrypoint.sh \
    && chown -R www-data:www-data storage bootstrap/cache
EXPOSE 80
ENTRYPOINT ["entrypoint.sh"]
CMD ["apache2-foreground"]

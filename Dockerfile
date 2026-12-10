# TradeSim - image production (PHP 8.4 + Apache).
# Giao diện dùng Bootstrap/Chart.js qua CDN nên không cần stage Node.
FROM composer:2 AS composer

FROM php:8.6-apache

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    APACHE_DOCUMENT_ROOT=/var/www/html/public

RUN apt-get update \
    && apt-get install -y --no-install-recommends libicu-dev libzip-dev unzip git default-mysql-client \
    && docker-php-ext-install -j"$(nproc)" pdo_mysql bcmath intl zip opcache pcntl \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite headers \
    && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
    && sed -ri 's!/var/www/!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/apache2.conf /etc/apache2/conf-available/*.conf \
    && printf '<Directory /var/www/html/public>\n    AllowOverride All\n</Directory>\nServerTokens Prod\nServerSignature Off\n' > /etc/apache2/conf-available/tradesim.conf \
    && a2enconf tradesim \
    && mv "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && printf 'expose_php=Off\nmemory_limit=256M\nopcache.enable=1\nopcache.validate_timestamps=0\nopcache.memory_consumption=128\n' > "$PHP_INI_DIR/conf.d/tradesim.ini"

COPY --from=composer /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Cài thư viện trước để tận dụng cache layer.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --no-progress --prefer-dist \
    # Seeder dữ liệu demo dùng factory + Faker (vốn ở require-dev): chỉ thêm Faker trong image, không đổi file repo.
    && composer require fakerphp/faker:^1.23 --no-scripts --no-interaction --no-progress --update-no-dev \
    && cp composer.json composer.lock /tmp/

COPY . .

# Giữ bản composer.json/lock có Faker ở "require" (COPY ở trên đã ghi đè bằng bản của repo).
RUN cp /tmp/composer.json /tmp/composer.lock ./ \
    && composer dump-autoload --optimize --no-dev --no-interaction \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/public bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R ug+rwX storage bootstrap/cache \
    && sed -i 's/\r$//' docker/entrypoint.sh \
    && chmod +x docker/entrypoint.sh

ENTRYPOINT ["/var/www/html/docker/entrypoint.sh"]
CMD ["apache2-foreground"]

FROM php:8.2-apache

RUN apt-get update && apt-get install -y --no-install-recommends \
    git unzip pkg-config libpq-dev libzip-dev zlib1g-dev libpng-dev libjpeg62-turbo-dev libwebp-dev libonig-dev libsqlite3-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && for ext in pdo_mysql pdo_pgsql pdo_sqlite mbstring zip gd bcmath fileinfo; do \
         php -m | grep -iq "^${ext}$" || docker-php-ext-install -j"$(nproc)" "${ext}"; \
       done \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-scripts

COPY . .

RUN sed -ri 's!/var/www/html!/var/www/html/public!g' /etc/apache2/sites-available/*.conf /etc/apache2/apache2.conf \
    && printf '<Directory /var/www/html/public>\n\tAllowOverride All\n\tRequire all granted\n</Directory>\n' > /etc/apache2/conf-available/laravel.conf \
    && a2enconf laravel \
    && printf 'upload_max_filesize=16M\npost_max_size=20M\n' > /usr/local/etc/php/conf.d/uploads.ini \
    && mkdir -p storage/framework/cache storage/framework/sessions storage/framework/views storage/app/public bootstrap/cache database \
    && chown -R www-data:www-data storage bootstrap/cache database \
    && chmod +x docker-entrypoint.sh

EXPOSE 8080

ENTRYPOINT ["./docker-entrypoint.sh"]

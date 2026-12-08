FROM php:8.2-apache

RUN apt-get update && apt-get install -y \
    git unzip libpq-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev \
    libzip-dev libicu-dev libonig-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo pdo_pgsql pgsql gd zip intl mbstring opcache \
    && a2enmod rewrite \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && chown -R www-data:www-data storage bootstrap/cache \
    && sed -i 's|/var/www/html|/var/www/html/public|g' /etc/apache2/sites-available/000-default.conf

EXPOSE 10000

CMD sh -c "sed -i 's/Listen 80/Listen ${PORT:-10000}/g' /etc/apache2/ports.conf && sed -i 's/:80/:${PORT:-10000}/g' /etc/apache2/sites-available/000-default.conf && php artisan storage:link || true && apache2-foreground"

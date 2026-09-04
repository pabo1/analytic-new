FROM php:8.4-fpm-alpine

RUN apk add --no-cache \
    git curl libzip-dev zip unzip \
    icu-dev oniguruma-dev libpng-dev freetype-dev libjpeg-turbo-dev \
    postgresql-dev

RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install pdo_pgsql pgsql mbstring zip exif pcntl bcmath gd intl opcache

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

COPY composer.json composer.lock ./
# Без --no-dev: сидеры демо-данных (DemoForecastDataSeeder → фабрики) используют
# fakerphp/faker, который лежит в require-dev.
RUN composer install --no-scripts --no-autoloader --prefer-dist

COPY . .
RUN composer dump-autoload --optimize

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

CMD ["php-fpm"]

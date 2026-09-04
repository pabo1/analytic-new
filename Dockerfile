# Фронтенд-ассеты (Tailwind/Vite) - раньше этого стейджа не было вообще,
# в public/build лежало то, что собрали руками до контейнеризации. Из-за
# этого новые Blade-вьюхи (логин, 2FA) рендерились совсем без стилей -
# Tailwind v4 сканирует классы из исходников на build, а не во время выдачи.
FROM node:22.23.2-alpine AS assets
WORKDIR /app
RUN npm install -g npm@latest
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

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
COPY --from=assets /app/public/build ./public/build
RUN composer dump-autoload --optimize

RUN chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

CMD ["php-fpm"]

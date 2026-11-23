FROM php:8.5-cli

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        curl git unzip libcurl4-openssl-dev libfreetype-dev libjpeg62-turbo-dev libpng-dev libwebp-dev libzip-dev libonig-dev libxml2-dev libsqlite3-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" curl xmlwriter fileinfo mbstring gd zip sqlite3 pdo_sqlite pdo_mysql pcntl \
    && rm -rf /var/lib/apt/lists/*

RUN curl -fsSL https://phar.phpunit.de/phpunit-10.phar -o /usr/local/bin/phpunit \
    && chmod +x /usr/local/bin/phpunit

ENV TZ=Europe/Budapest

WORKDIR /app
EXPOSE 8080
CMD ["php", "-S", "0.0.0.0:8080", "-t", "webroot"]

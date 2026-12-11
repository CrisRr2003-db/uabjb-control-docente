FROM php:8.5-fpm-alpine

RUN apk add --no-cache nginx bash curl ca-certificates nodejs npm libpng-dev libzip-dev oniguruma-dev \
    && docker-php-ext-install pdo_mysql mbstring exif pcntl bcmath gd zip

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && if [ -f package.json ]; then npm install && npm run build; fi \
    && cp docker/default.conf /etc/nginx/http.d/default.conf \
    && chmod +x docker/start.sh \
    && chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache

RUN echo "max_execution_time = 300" > /usr/local/etc/php/conf.d/timeouts.ini

EXPOSE 10000
CMD ["/var/www/html/docker/start.sh"]
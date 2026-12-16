FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist
COPY . .
RUN composer dump-autoload --optimize --no-dev --no-scripts

FROM node:20-alpine AS assets
WORKDIR /app
COPY --from=vendor /app /app
RUN npm ci && npm run build

FROM php:8.3-cli
WORKDIR /app
COPY --from=vendor /app /app
COPY --from=assets /app/public/build /app/public/build
RUN touch database/database.sqlite \
    && chmod -R 777 storage bootstrap/cache database
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh
EXPOSE 10000
CMD ["docker-entrypoint.sh"]
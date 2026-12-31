FROM php:8.4-cli-bookworm
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && docker-php-ext-install pdo_mysql \
    && rm -rf /var/lib/apt/lists/*
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
WORKDIR /app
ENV COMPOSER_ALLOW_SUPERUSER=1
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-scripts --no-progress --no-interaction --prefer-dist --no-autoloader
COPY . .
RUN composer dump-autoload --no-scripts --optimize \
    && mkdir -p var public/uploads/products \
    && touch .env.local \
    && chown -R www-data:www-data .env.local var public/uploads/products
USER www-data
CMD ["sh", "docker/start.sh"]

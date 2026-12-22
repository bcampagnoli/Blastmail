FROM php:8.3-cli

# System dependencies
RUN apt-get update && apt-get install -y \
    unzip \
    git \
    zip \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions (pdo_sqlite ships with the base image; pdo_mysql allows switching to MySQL)
RUN docker-php-ext-install pdo pdo_mysql opcache zip

COPY ./docker/php/opcache.ini /usr/local/etc/php/conf.d/opcache.ini

# Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# Install dependencies first to take advantage of the layer cache.
# This image is meant for local development, so dev dependencies (Pest, Pint...) are included.
COPY composer.json composer.lock ./
RUN composer install --no-interaction --no-scripts --no-autoloader --prefer-dist

# Copy the application and build the autoloader
COPY . .
RUN composer dump-autoload --optimize \
    && chown -R www-data:www-data storage bootstrap/cache


# ==========================================
# Stage 1: Build PHP extensions
# ==========================================
FROM php:8.5-fpm-alpine3.23 AS php-builder

RUN apk add --no-cache --virtual .build-deps \
    $PHPIZE_DEPS \
    linux-headers \
    libpng-dev \
    libjpeg-turbo-dev \
    freetype-dev \
    libzip-dev \
    oniguruma-dev \
    && docker-php-ext-configure gd \
        --with-freetype \
        --with-jpeg \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql \
        mbstring \
        zip \
        exif \
        pcntl \
        bcmath \
        gd


# ==========================================
# Stage 2: Composer dependencies
# ==========================================
FROM php-builder AS vendor-builder

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --no-interaction \
    --no-progress \
    --prefer-dist \
    --no-scripts \
    --optimize-autoloader

COPY . .

RUN composer dump-autoload \
    --no-dev \
    --optimize \
    --no-interaction


# ==========================================
# Stage 3: Production
# ==========================================
FROM php:8.5-fpm-alpine3.23 AS production

WORKDIR /var/www/html

# Only runtime libraries
RUN apk add --no-cache \
    libpng \
    libjpeg-turbo \
    freetype \
    libzip \
    tzdata \
    oniguruma


ENV TZ=Asia/Ho_Chi_Minh
RUN cp /usr/share/zoneinfo/$TZ /etc/localtime && echo $TZ > /etc/timezone

# (Tùy chọn) Khai báo luôn trong php.ini để PHP nhận diện chắc chắn
RUN echo "date.timezone = \"Asia/Ho_Chi_Minh\"" > /usr/local/etc/php/conf.d/timezone.ini
# Copy PHP extensions and configuration
COPY --from=php-builder \
    /usr/local/lib/php/extensions/ \
    /usr/local/lib/php/extensions/

COPY --from=php-builder \
    /usr/local/etc/php/conf.d/ \
    /usr/local/etc/php/conf.d/

# Copy application
COPY --from=vendor-builder --chown=www-data:www-data \
    /app/ /var/www/html/

RUN mkdir -p storage bootstrap/cache \
    && chown -R www-data:www-data storage bootstrap/cache \
    && chmod -R 775 storage bootstrap/cache

EXPOSE 9000

CMD ["php-fpm"]

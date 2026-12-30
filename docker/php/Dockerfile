FROM php:8.4-fpm

ARG USER_ID=1000
ARG GROUP_ID=1000

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git \
        unzip \
        curl \
        libpq-dev \
        libicu-dev \
        libonig-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && JOBS="$(nproc)" && if [ "$JOBS" -gt 4 ]; then JOBS=4; fi \
    && docker-php-ext-install -j"$JOBS" pdo_pgsql mbstring intl zip gd exif pcntl opcache \
    && pecl install pcov \
    && docker-php-ext-enable pcov \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer

# Workers PHP-FPM działają jako www-data z UID/GID użytkownika hosta —
# pliki w ./var (cache, logi, sesje) nie należą do roota.
RUN groupmod -o -g "${GROUP_ID}" www-data \
    && usermod -o -u "${USER_ID}" -g "${GROUP_ID}" www-data \
    && mkdir -p /app/var \
    && chown -R www-data:www-data /app

COPY docker/php/php.ini /usr/local/etc/php/conf.d/zz-app.ini
COPY docker/php/zz-pool.conf /usr/local/etc/php-fpm.d/zz-app-pool.conf

WORKDIR /app

EXPOSE 9000

CMD ["php-fpm"]

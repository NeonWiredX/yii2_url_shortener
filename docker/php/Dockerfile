FROM php:8.5-fpm

ARG UID=1000
ARG GID=1000

# mbstring и opcache уже собраны в php:8.5-fpm — их доустановка ломает сборку.
RUN apt-get update && apt-get install -y --no-install-recommends \
        git \
        unzip \
        libicu-dev \
        libzip-dev \
        libpng-dev \
        libjpeg62-turbo-dev \
        libfreetype6-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install \
        pdo_mysql \
        mysqli \
        intl \
        zip \
        gd \
        bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

# Совмещаем uid/gid www-data с хостовым пользователем, чтобы runtime/ и assets/
# писались без проблем с правами на bind-mount.
RUN if [ "$(id -u www-data)" != "${UID}" ]; then \
        groupmod -o -g "${GID}" www-data && \
        usermod  -o -u "${UID}" -g "${GID}" www-data; \
    fi

WORKDIR /var/www/backend

USER www-data

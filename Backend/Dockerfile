FROM php:8.2-cli

# Dépendances système + extensions PHP
RUN apt-get update && apt-get install -y \
    git unzip zip curl \
    autoconf pkg-config libssl-dev \
    libzip-dev libxml2-dev libonig-dev \
    libicu-dev \
    && docker-php-ext-install pdo_mysql zip intl \
    && rm -rf /var/lib/apt/lists/*

# Composer
RUN curl -sS https://getcomposer.org/installer \
    | php -- --install-dir=/usr/local/bin --filename=composer

# Extension MongoDB pour PHP (version 2.x requise)
RUN pecl install mongodb \
    && docker-php-ext-enable mongodb


WORKDIR /app


EXPOSE 8000

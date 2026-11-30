FROM php:8.2-apache

# GD は JPEG / WebP 対応でビルドする（アップロード画像を JPEG に再エンコードするため）
# exif は再エンコードで消える「写真の向き」を保存前に読み取るために入れる
RUN apt-get update && apt-get install -y \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libonig-dev \
    libicu-dev \
    && docker-php-ext-configure gd --with-jpeg --with-webp \
    && docker-php-ext-install pdo_mysql zip gd intl bcmath exif \
    && a2enmod rewrite \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY uploads.ini /usr/local/etc/php/conf.d/uploads.ini
COPY errors.ini /usr/local/etc/php/conf.d/errors.ini

WORKDIR /var/www/html

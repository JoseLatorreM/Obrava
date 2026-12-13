# Imagen PHP 8.5 para OBRAVA.CL (FPM + extensiones del proyecto).
FROM php:8.5-fpm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        git unzip \
        libicu-dev libzip-dev libpng-dev libjpeg62-turbo-dev libfreetype6-dev libwebp-dev \
        libonig-dev libxml2-dev \
        poppler-utils \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" \
        pdo_mysql mbstring intl zip gd soap bcmath \
    && rm -rf /var/lib/apt/lists/*

COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
COPY 99-obrava.ini /usr/local/etc/php/conf.d/99-obrava.ini

# Pool FPM dimensionado para picos de catálogo (4 vCPU / 8 GB):
# 24 workers, con reciclaje cada 500 peticiones para evitar fugas de memoria.
RUN sed -i \
        -e 's/^pm\.max_children = .*/pm.max_children = 24/' \
        -e 's/^pm\.start_servers = .*/pm.start_servers = 8/' \
        -e 's/^pm\.min_spare_servers = .*/pm.min_spare_servers = 4/' \
        -e 's/^pm\.max_spare_servers = .*/pm.max_spare_servers = 8/' \
        /usr/local/etc/php-fpm.d/www.conf \
    && printf '\npm.max_requests = 500\n' >> /usr/local/etc/php-fpm.d/www.conf

# Muchos certificados .pfx del SII usan RC2/3DES (legacy). OpenSSL 3 los deja
# fuera del provider default, así que activamos también el legacy.
RUN sed -i '/^\[provider_sect\]/a legacy = legacy_sect' /etc/ssl/openssl.cnf \
    && sed -i '/^\[default_sect\]/,/^\[/ s/^# activate = 1/activate = 1/' /etc/ssl/openssl.cnf \
    && printf '\n[legacy_sect]\nactivate = 1\n' >> /etc/ssl/openssl.cnf

WORKDIR /var/www/html

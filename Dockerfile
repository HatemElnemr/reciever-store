FROM php:8.3-apache-bookworm

RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libcurl4-openssl-dev \
        libfreetype6-dev \
        libicu-dev \
        libjpeg62-turbo-dev \
        libonig-dev \
        libpng-dev \
        libwebp-dev \
        libzip-dev \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j"$(nproc)" curl gd intl mbstring mysqli zip \
    && a2enmod rewrite headers \
    && rm -rf /var/lib/apt/lists/*

COPY . /var/www/html/

# Keep OpenCart's writable storage and Composer packages outside the public web root.
RUN mkdir -p /opt/opencart-storage-seed \
    && cp -a /var/www/html/system/storage/. /opt/opencart-storage-seed/ \
    && rm -rf /var/www/html/system/storage \
    && mkdir -p /var/www/html/system/storage \
    && cp /var/www/html/.htaccess.txt /var/www/html/.htaccess \
    && printf '%s\n' \
        '<Directory /var/www/html>' \
        '    Options FollowSymLinks' \
        '    AllowOverride All' \
        '    Require all granted' \
        '</Directory>' > /etc/apache2/conf-available/opencart.conf \
    && a2enconf opencart \
    && printf '%s\n' 'upload_max_filesize=32M' 'post_max_size=40M' 'memory_limit=256M' 'max_execution_time=120' > /usr/local/etc/php/conf.d/opencart.ini

ENV OC_STORAGE_PATH=/data/storage/
ENV APP_URL=http://localhost/

COPY deployment/docker-entrypoint.sh /usr/local/bin/opencart-entrypoint
RUN chmod +x /usr/local/bin/opencart-entrypoint

EXPOSE 8080
ENTRYPOINT ["/usr/local/bin/opencart-entrypoint"]

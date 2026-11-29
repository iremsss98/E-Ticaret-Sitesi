# KİDGO — PHP 8.3 + Apache
FROM php:8.3-apache

RUN apt-get update \
 && apt-get install -y --no-install-recommends libjpeg62-turbo-dev libpng-dev libwebp-dev libfreetype6-dev \
 && docker-php-ext-configure gd --with-jpeg --with-webp --with-freetype \
 && docker-php-ext-install -j"$(nproc)" pdo_mysql gd exif \
 && rm -rf /var/lib/apt/lists/*

# Web kökü public/; .htaccess yönlendirmeleri için mod_rewrite
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN a2enmod rewrite \
 && sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && sed -ri 's!AllowOverride None!AllowOverride All!g' /etc/apache2/apache2.conf \
 && printf 'upload_max_filesize=6M\npost_max_size=50M\nmax_file_uploads=20\nexpose_php=Off\n' > /usr/local/etc/php/conf.d/kidgo.ini

WORKDIR /var/www/html
COPY . .
RUN mkdir -p public/uploads/listings && chown -R www-data:www-data public/uploads

EXPOSE 80

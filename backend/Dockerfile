FROM serversideup/php:8.5-fpm-nginx

USER root

# Install ekstensi PHP tambahan yang umum dipakai Laravel
RUN install-php-extensions bcmath intl gd zip opcache pdo_mysql

# Salin semua kode Laravel ke dalam container
COPY --chown=www-data:www-data . /var/www/html

USER www-data

# Install dependency PHP tanpa dev package
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Pastikan permission folder storage dan cache aman
RUN chmod -R 775 storage bootstrap/cache

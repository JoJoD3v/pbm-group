FROM serversideup/php:8.3-fpm-nginx

USER root
RUN install-php-extensions gd intl
USER www-data

COPY --chown=www-data:www-data . /var/www/html
RUN composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader

FROM hyperf/hyperf:8.2-alpine-v3.18-swoole

WORKDIR /package
COPY composer.json /package/composer.json
COPY src /package/src
COPY config /package/config

WORKDIR /opt/www
COPY demo/composer.json /opt/www/composer.json
RUN composer config repositories.package path /package \
    && composer install --no-interaction --prefer-dist --optimize-autoloader

COPY demo /opt/www

EXPOSE 9501
CMD ["php", "bin/hyperf.php", "start"]

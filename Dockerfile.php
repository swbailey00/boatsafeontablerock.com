FROM php:8.3-fpm-alpine

RUN apk add --no-cache curl-dev libxml2-dev \
    && docker-php-ext-install pdo_mysql curl \
    && apk del curl-dev libxml2-dev

# Security: hide PHP version, disable error display
RUN echo "expose_php = Off" > /usr/local/etc/php/conf.d/security.ini \
    && echo "display_errors = Off" >> /usr/local/etc/php/conf.d/security.ini

COPY . /var/www/html
RUN touch /var/www/html/boatsafe.db \
    && chown -R www-data:www-data /var/www/html/boatsafe.db

COPY docker-entrypoint.sh /docker-entrypoint.sh
RUN chmod +x /docker-entrypoint.sh
ENTRYPOINT ["/docker-entrypoint.sh"]
CMD ["php-fpm"]

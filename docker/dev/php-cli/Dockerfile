FROM php:8.3-cli-alpine

RUN apk add --no-cache linux-headers \
    && docker-php-ext-configure sockets \
    && docker-php-ext-install sockets \
    && rm -rf /tmp/*

RUN mv $PHP_INI_DIR/php.ini-development $PHP_INI_DIR/php.ini

RUN addgroup -g 1000 app && adduser -u 1000 -G app -s /bin/sh -D app

COPY --from=composer:latest /usr/bin/composer /usr/local/bin/composer

WORKDIR /app

USER app

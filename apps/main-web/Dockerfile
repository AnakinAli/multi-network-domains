FROM node:24.11.1-bookworm AS node_upstream

FROM php:8.4-apache-bookworm

RUN apt-get update && apt-get install -y --no-install-recommends \
    curl \
    git \
    unzip \
    libicu-dev \
    libonig-dev \
    libxml2-dev \
    libzip-dev \
    && rm -rf /var/lib/apt/lists/*

RUN docker-php-ext-configure intl \
    && docker-php-ext-install -j"$(nproc)" \
    bcmath \
    exif \
    intl \
    mbstring \
    opcache \
    pcntl \
    pdo_mysql \
    sockets \
    zip

RUN pecl install xdebug \
    && docker-php-ext-enable xdebug \
    && printf '%s\n' \
    'xdebug.mode=${XDEBUG_MODE}' \
    'xdebug.client_host=${XDEBUG_CLIENT_HOST}' \
    'xdebug.client_port=${XDEBUG_CLIENT_PORT}' \
    'xdebug.start_with_request=${XDEBUG_START_WITH_REQUEST}' \
    >> /usr/local/etc/php/conf.d/docker-php-ext-xdebug.ini

RUN a2enmod headers rewrite

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

COPY --from=node_upstream /usr/local/lib/node_modules /usr/local/lib/node_modules
COPY --from=node_upstream /usr/local/bin/node /usr/local/bin/node
RUN ln -sf ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -sf ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

RUN printf '%s\n' \
    '<VirtualHost *:80>' \
    '    DocumentRoot /var/www/html/public' \
    '    <Directory /var/www/html/public>' \
    '        AllowOverride All' \
    '        Require all granted' \
    '    </Directory>' \
    '    ErrorLog ${APACHE_LOG_DIR}/error.log' \
    '    CustomLog ${APACHE_LOG_DIR}/access.log combined' \
    '</VirtualHost>' \
    > /etc/apache2/sites-available/000-default.conf

ENV XDEBUG_MODE=develop,debug,coverage \
    XDEBUG_CLIENT_HOST=host.docker.internal \
    XDEBUG_CLIENT_PORT=9003 \
    XDEBUG_START_WITH_REQUEST=trigger \
    PLAYWRIGHT_BROWSERS_PATH=0

WORKDIR /var/www/html

ARG HOST_UID=1000
ARG HOST_GID=1000
RUN groupmod -o -g "${HOST_GID}" www-data \
    && usermod -o -u "${HOST_UID}" -g www-data www-data

COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint
COPY docker-cli-entrypoint.sh /usr/local/bin/docker-cli-entrypoint
RUN chmod +x /usr/local/bin/docker-entrypoint /usr/local/bin/docker-cli-entrypoint

COPY --chown=www-data:www-data . .

RUN chown -R www-data:www-data storage bootstrap/cache \
    && composer install --no-interaction --prefer-dist --optimize-autoloader \
    && npm ci --no-audit --no-fund \
    && npm run playwright:install:deps \
    && chown -R www-data:www-data /var/www/html

EXPOSE 80

ENTRYPOINT ["docker-entrypoint"]
CMD ["apache2-foreground"]

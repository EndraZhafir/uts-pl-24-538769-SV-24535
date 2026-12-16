FROM dunglas/frankenphp:1.2.5-php8.3-alpine

ENV SERVER_NAME=":8000" \
    XDG_DATA_HOME=/data \
    XDG_CONFIG_HOME=/config

WORKDIR /app

RUN apk update && apk upgrade --no-cache \
    && apk add --no-cache curl \
    && install-php-extensions \
        pdo_mysql \
        pcntl \
        bcmath \
        zip \
        intl \
        opcache

COPY --from=composer:2.8.5 /usr/bin/composer /usr/bin/composer

RUN addgroup -g 1000 -S appgroup \
    && adduser -u 1000 -S appuser -G appgroup \
    && mkdir -p /data/caddy /config/caddy \
        /app/storage/logs \
        /app/storage/framework/cache \
        /app/storage/framework/sessions \
        /app/storage/framework/views \
        /app/bootstrap/cache \
    && chown -R appuser:appgroup /app /data /config

COPY --chown=appuser:appgroup composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist

COPY --chown=appuser:appgroup . .

RUN composer dump-autoload --optimize --no-dev \
    && chown -R appuser:appgroup /app/vendor /app/storage /app/bootstrap/cache \
    && chmod -R 775 /app/storage /app/bootstrap/cache

USER appuser

EXPOSE 8000

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]

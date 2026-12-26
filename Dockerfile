# syntax=docker/dockerfile:1
# Build from the repository root. Only code and the four sample images are used.
FROM php:8.5-apache-bookworm AS build
WORKDIR /srv/boxing/CODE/boxing-shop
COPY --from=composer:2 /usr/bin/composer /usr/local/bin/composer
RUN apt-get update && apt-get install -y --no-install-recommends unzip \
    && rm -rf /var/lib/apt/lists/*
COPY CODE/boxing-shop/composer.json CODE/boxing-shop/composer.lock ./
RUN COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-interaction --prefer-dist \
    --no-scripts --no-plugins --no-progress --no-autoloader
COPY CODE/boxing-shop/artisan ./
COPY CODE/boxing-shop/app/ ./app/
COPY CODE/boxing-shop/bootstrap/app.php CODE/boxing-shop/bootstrap/providers.php ./bootstrap/
COPY CODE/boxing-shop/config/ ./config/
COPY CODE/boxing-shop/database/migrations/ ./database/migrations/
COPY CODE/boxing-shop/database/seeders/ ./database/seeders/
COPY CODE/boxing-shop/public/index.php CODE/boxing-shop/public/favicon.ico ./public/
COPY CODE/boxing-shop/public/boxing/ ./public/boxing/
COPY CODE/boxing-shop/resources/views/ ./resources/views/
COPY CODE/boxing-shop/routes/ ./routes/
COPY DATA/sample-data/gang-tay.json /srv/boxing/DATA/sample-data/gang-tay.json
COPY DATA/sample-data/anh/gang-*.png /srv/boxing/DATA/sample-data/anh/
COPY deploy/render/prepare.sh /tmp/prepare.sh
RUN sed -i 's/\r$//' /tmp/prepare.sh && sh /tmp/prepare.sh

FROM php:8.5-apache-bookworm AS server
WORKDIR /srv/boxing/CODE/boxing-shop
ENV PORT=10000 APP_ENV=production APP_DEBUG=false APP_NAME="Boxing Shop" \
    DB_CONNECTION=sqlite DB_DATABASE=/srv/boxing/CODE/boxing-shop/storage/boxing/demo.sqlite \
    LOG_CHANNEL=stderr LOG_LEVEL=warning CACHE_STORE=file QUEUE_CONNECTION=sync \
    SESSION_DRIVER=file SESSION_SECURE_COOKIE=true SESSION_HTTP_ONLY=true \
    SESSION_SAME_SITE=lax SESSION_COOKIE=boxing_demo_session MAIL_MAILER=array
COPY --from=build /srv/boxing/CODE/boxing-shop/ ./
COPY deploy/render/apache.conf /etc/apache2/sites-available/000-default.conf
COPY deploy/render/start.sh deploy/render/accounts.php /opt/boxing/
RUN set -eu; \
    sed -i 's/\r$//' /opt/boxing/start.sh /etc/apache2/sites-available/000-default.conf; \
    a2enmod rewrite headers; \
    echo 'Listen 0.0.0.0:${PORT}' > /etc/apache2/ports.conf; \
    printf '%s\n' 'ServerName localhost' 'ServerTokens Prod' 'ServerSignature Off' > /etc/apache2/conf-enabled/zz-boxing.conf; \
    cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"; \
    printf '%s\n' 'expose_php=Off' 'display_errors=Off' 'log_errors=On' 'upload_max_filesize=3M' 'post_max_size=5M' 'memory_limit=96M' > "$PHP_INI_DIR/conf.d/boxing.ini"; \
    printf '%s\n' 'StartServers 1' 'MinSpareServers 1' 'MaxSpareServers 2' 'MaxRequestWorkers 4' 'MaxConnectionsPerChild 250' > /etc/apache2/mods-available/mpm_prefork.conf; \
    chown -R www-data:www-data storage bootstrap/cache; \
    php -l /opt/boxing/accounts.php && apache2ctl -t
EXPOSE 10000

# Test in a separate layer, without publishing the test sessions or modified data.
FROM server AS smoke
COPY deploy/render/check.php /tmp/check.php
RUN set -eu; \
    export PORT=10000 RENDER_EXTERNAL_URL=https://boxing-demo.invalid; \
    sh /opt/boxing/start.sh & server_pid=$!; \
    trap 'kill "$server_pid" 2>/dev/null || true' EXIT; \
    php /tmp/check.php && touch /tmp/boxing-ok

FROM server AS release
COPY --from=smoke /tmp/boxing-ok /opt/boxing/checked
CMD ["sh", "/opt/boxing/start.sh"]

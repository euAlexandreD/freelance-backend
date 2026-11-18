# Imagem de produção da API (usada no Render). Em desenvolvimento continue com
# `php artisan serve` + `docker compose up -d pgsql mailpit`.
FROM dunglas/frankenphp:1-php8.4-bookworm

RUN install-php-extensions pdo_pgsql pgsql intl zip opcache pcntl

# A imagem oficial dá ao binário a permissão de abrir portas abaixo de 1024
# (cap_net_bind_service). O Render não permite essa permissão, e o processo falha
# com "Operation not permitted". Usamos a porta 8080, então ela não faz falta.
RUN setcap -r /usr/local/bin/frankenphp

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Dependências primeiro: só reinstala quando composer.json/lock mudam.
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --no-interaction --prefer-dist

COPY . .
RUN composer dump-autoload --optimize --no-dev \
    && php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs \
    && chmod +x docker/start.sh

ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    PORT=8080

EXPOSE 8080

CMD ["docker/start.sh"]

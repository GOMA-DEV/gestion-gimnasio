# Imagen de la aplicación. Necesita una base de datos MySQL aparte
# (ver docker-compose.yml para correrla en local con MySQL 8.4).
FROM dunglas/frankenphp:1-php8.4-alpine

RUN install-php-extensions pdo_mysql opcache \
 && cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini"

WORKDIR /app
COPY Caddyfile /etc/caddy/Caddyfile
COPY app ./app
COPY bin ./bin
COPY database ./database
COPY public ./public
COPY views ./views

ENV PORT=80
CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]

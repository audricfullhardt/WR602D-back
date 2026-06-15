# syntax=docker/dockerfile:1
FROM php:8.4-fpm-alpine AS base

# --- Dépendances système + extensions PHP ---
RUN apk add --no-cache \
        nginx \
        supervisor \
        bash \
        icu-dev \
        oniguruma-dev \
        libzip-dev \
    && docker-php-ext-install -j"$(nproc)" \
        intl \
        pdo \
        pdo_mysql \
        zip \
        opcache

# Configuration OPcache pour la prod
RUN { \
        echo 'opcache.enable=1'; \
        echo 'opcache.enable_cli=0'; \
        echo 'opcache.memory_consumption=128'; \
        echo 'opcache.max_accelerated_files=20000'; \
        echo 'opcache.validate_timestamps=0'; \
        echo 'opcache.preload_user=www-data'; \
    } > /usr/local/etc/php/conf.d/opcache.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html

# --- Dépendances PHP (cache de couches tant que les lockfiles ne changent pas) ---
# --no-scripts : pas d'accès DB/env au build, les auto-scripts tournent à l'exécution.
COPY composer.json composer.lock symfony.lock ./
RUN composer install --no-dev --no-scripts --no-progress --no-interaction --prefer-dist

# --- Code applicatif ---
COPY . .
RUN composer dump-autoload --no-dev --optimize --classmap-authoritative

# --- Configs Nginx / Supervisor / entrypoint ---
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

# var/ doit être inscriptible par php-fpm (www-data)
RUN mkdir -p var && chown -R www-data:www-data var

EXPOSE 80

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/supervisord.conf"]

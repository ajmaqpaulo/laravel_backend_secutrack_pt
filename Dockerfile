# syntax=docker/dockerfile:1.7
# Imagen Laravel para producccion con PHP-FPM + nginx en un solo container.
# Para escenarios HA reales separar nginx en su propio container detras
# de un Service ClusterIP — aqui priorizamos simplicidad para el showcase.

# ── Build stage: composer install + opt cache ─────────────────────────
FROM composer:2 AS vendor
WORKDIR /app
COPY composer.json composer.lock* ./
RUN --mount=type=cache,target=/tmp/composer-cache \
    composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

COPY . .
RUN composer dump-autoload --optimize --no-dev

# ── Runtime: PHP-FPM 8.4 + nginx + drivers SQL Server ─────────────────
FROM php:8.4-fpm-bookworm AS runtime

ENV DEBIAN_FRONTEND=noninteractive

# Drivers SQL Server + extensiones requeridas por Laravel.
RUN apt-get update && apt-get install -y --no-install-recommends \
        gnupg apt-transport-https curl ca-certificates lsb-release \
        nginx supervisor unzip libzip-dev libicu-dev libonig-dev \
 && curl -sSL https://packages.microsoft.com/keys/microsoft.asc | gpg --dearmor -o /usr/share/keyrings/microsoft.gpg \
 && echo "deb [arch=amd64,arm64 signed-by=/usr/share/keyrings/microsoft.gpg] https://packages.microsoft.com/debian/12/prod bookworm main" > /etc/apt/sources.list.d/mssql-release.list \
 && apt-get update \
 && ACCEPT_EULA=Y apt-get install -y msodbcsql18 unixodbc-dev \
 && pecl install sqlsrv pdo_sqlsrv \
 && docker-php-ext-enable sqlsrv pdo_sqlsrv \
 && docker-php-ext-install pdo pdo_mysql zip intl bcmath opcache \
 && rm -rf /var/lib/apt/lists/*

# Usuario no-root (uid 10001 para coherencia con el resto del portafolio).
RUN groupadd --system --gid 10001 app \
 && useradd  --system --uid 10001 --gid app --no-create-home --shell /usr/sbin/nologin app

WORKDIR /var/www/html
COPY --from=vendor --chown=10001:10001 /app /var/www/html

# nginx + php-fpm + supervisord para mantener ambos en foreground.
COPY docker/nginx.conf       /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisor/conf.d/secutrack.conf
COPY docker/entrypoint.sh    /usr/local/bin/entrypoint
RUN chmod +x /usr/local/bin/entrypoint \
 && mkdir -p /var/www/html/storage/framework/{cache,sessions,views} \
             /var/www/html/storage/logs /var/www/html/bootstrap/cache \
 && chown -R 10001:10001 /var/www/html/storage /var/www/html/bootstrap/cache

EXPOSE 8000
HEALTHCHECK --interval=15s --timeout=3s --retries=20 --start-period=20s \
    CMD curl -fsS http://127.0.0.1:8000/api/health/ready || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisor/conf.d/secutrack.conf"]


# Stage 1: Install Composer dependencies
FROM composer:2 AS vendor

WORKDIR /app

COPY composer.json composer.lock ./

RUN composer install \
    --no-dev \
    --optimize-autoloader \
    --no-interaction \
    --ignore-platform-reqs

# Stage 2: Production PHP runtime
FROM php:8.3-apache

RUN apt-get update \
    && apt-get install -y --no-install-recommends libpq-dev \
    && docker-php-ext-install pdo pdo_pgsql bcmath \
    && rm -rf /var/lib/apt/lists/*

# Configure Apache for Cloud Run
RUN sed -i 's/Listen 80/Listen 8080/g' \
    /etc/apache2/ports.conf \
    && sed -i 's/:80>/:8080>/g' \
    /etc/apache2/sites-available/000-default.conf \
    && sed -i 's|DocumentRoot /var/www/html|DocumentRoot /var/www/html/public|g' \
    /etc/apache2/sites-available/000-default.conf

# Create non-root application user
RUN useradd -m -u 1000 appuser \
    && mkdir -p /var/www/html/storage/uploads \
    && mkdir -p /var/run/apache2 \
    && mkdir -p /var/lock/apache2 \
    && chown -R appuser:appuser \
       /var/www/html \
       /var/log/apache2 \
       /var/run/apache2 \
       /var/lock/apache2

WORKDIR /var/www/html
RUN printf "upload_max_filesize=10M\npost_max_size=12M\n" > /usr/local/etc/php/conf.d/uploads.ini

COPY --chown=appuser:appuser --from=vendor /app/vendor ./vendor
COPY --chown=appuser:appuser shared/ ./shared/
COPY --chown=appuser:appuser app-processor/public/ ./public/

USER appuser

EXPOSE 8080

CMD ["apache2-foreground"]


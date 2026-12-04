FROM php:8.2-apache

# System dependencies
RUN apt-get update && apt-get install -y \
    libpng-dev \
    libjpeg62-turbo-dev \
    libfreetype6-dev \
    libzip-dev \
    zip \
    unzip \
    curl \
    git \
    libicu-dev \
    libonig-dev \
    libpq-dev \
    default-mysql-client \
    && rm -rf /var/lib/apt/lists/*

# PHP extensions
RUN docker-php-ext-configure gd --with-freetype --with-jpeg \
    && docker-php-ext-install -j$(nproc) \
    pdo_mysql \
    pdo_pgsql \
    pgsql \
    mysqli \
    gd \
    mbstring \
    intl \
    zip \
    bcmath \
    opcache

# OPcache + performance tuning — keeps compiled PHP bytecode in memory
# so Laravel doesn't recompile on every request. Major speed boost.
COPY php-opcache.ini /usr/local/etc/php/conf.d/opcache-recommended.ini
COPY php-limits.ini /usr/local/etc/php/conf.d/limits.ini

# Set Apache document root and configure for Laravel
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN echo "ServerName localhost" >> /etc/apache2/apache2.conf \
    && sed -ri -e 's!Listen 80!Listen 8080!g' /etc/apache2/ports.conf \
    && rm -f /etc/apache2/mods-enabled/mpm_event.load \
    && rm -f /etc/apache2/mods-enabled/mpm_event.conf \
    && rm -f /etc/apache2/mods-enabled/mpm_worker.load \
    && rm -f /etc/apache2/mods-enabled/mpm_worker.conf \
    && rm -f /etc/apache2/mods-enabled/mpm_prefork.load \
    && rm -f /etc/apache2/mods-enabled/mpm_prefork.conf \
    && a2enmod mpm_prefork rewrite headers \
    && rm -f /etc/apache2/mods-enabled/alias.conf /etc/apache2/mods-enabled/autoindex.conf

# Apache performance tuning — copy directly to conf-enabled (no a2enconf needed)
# Uses only <IfModule> guards so missing modules don't crash Apache
COPY apache-performance.conf /etc/apache2/conf-enabled/performance.conf

COPY 000-default.conf /etc/apache2/sites-available/000-default.conf

# Copy application
COPY . /var/www/html
WORKDIR /var/www/html

# Composer install
# NOTE: --optimize-autoloader dropped. It builds a classmap by tokenizing every
# PHP file, which peaks memory heavily and OOM-kills the build on Render's 512MB
# free builder (especially once the composer.json autoload change invalidated the
# Docker layer cache and forced a full re-install). PSR-4 autoloading works fine
# without it (marginally slower first request, negligible). COMPOSER_MEMORY_LIMIT=-1
# lets composer self-manage memory within the container limit.
RUN curl -sS https://getcomposer.org/installer | php -- --install-dir=/usr/local/bin --filename=composer \
    && COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --no-interaction

# Permissions and create required directories
RUN mkdir -p /var/www/html/storage/framework/{sessions,views,cache} \
    /var/www/html/storage/logs \
    /var/www/html/bootstrap/cache \
    && chown -R www-data:www-data /var/www/html \
    && chmod -R 775 /var/www/html/storage \
    && chmod -R 775 /var/www/html/bootstrap/cache

# Copy entrypoint
COPY entrypoint.sh /usr/local/bin/entrypoint.sh
RUN chmod +x /usr/local/bin/entrypoint.sh

EXPOSE 8080

HEALTHCHECK --interval=30s --timeout=5s --retries=3 \
  CMD curl -f http://localhost:8080/ || exit 1

CMD ["/usr/local/bin/entrypoint.sh"]
# Base image
FROM php:8.5.2-apache-bookworm

# --------------------------------------------------
# Apache configuration
# --------------------------------------------------

# Enable Apache modules required by Laravel
RUN a2enmod rewrite

# Set a safe global ServerName (prevents Apache warning)
RUN echo "ServerName 127.0.0.1" > /etc/apache2/conf-available/servername.conf \
    && a2enconf servername

# Copy custom VirtualHost for test.internal
COPY apache/test.internal.conf /etc/apache2/sites-available/test.internal.conf

# Enable the site and disable default
RUN a2ensite test.internal && a2dissite 000-default


# --------------------------------------------------
# System dependencies & PHP extensions
# --------------------------------------------------

RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    libzip-dev \
    unzip \
    git \
    curl \
    nano \
    && docker-php-ext-install pdo pdo_sqlite pdo_mysql zip \
    && apt-get clean \
    && rm -rf /var/lib/apt/lists/*


# --------------------------------------------------
# Composer
# --------------------------------------------------

RUN curl -sS https://getcomposer.org/installer \
    | php -- --install-dir=/usr/local/bin --filename=composer


# --------------------------------------------------
# Application files
# --------------------------------------------------

WORKDIR /var/www/html
COPY . .

# Copy env (development only – NOT for production)
RUN cp .env.example .env


# --------------------------------------------------
# Laravel setup
# --------------------------------------------------

RUN composer install --no-interaction --optimize-autoloader

RUN mkdir -p \
    storage/framework/cache \
    storage/framework/sessions \
    storage/framework/views \
    bootstrap/cache

# Fix permissions for Laravel
RUN chown -R www-data:www-data storage bootstrap/cache database \
    && chmod -R 775 storage bootstrap/cache database

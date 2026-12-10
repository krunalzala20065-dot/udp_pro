FROM php:8.2-cli

# Install system dependencies and PHP extensions required by BizPilot (MySQL, Excel/Zip, Images, PDF/XML)
RUN apt-get update && apt-get install -y --no-install-recommends \
    git \
    unzip \
    libzip-dev \
    libpng-dev \
    libjpeg62-turbo-dev \
    libwebp-dev \
    libfreetype6-dev \
    libxml2-dev \
    libonig-dev \
    default-mysql-client \
    && docker-php-ext-configure gd --with-freetype --with-jpeg --with-webp \
    && docker-php-ext-install -j$(nproc) pdo pdo_mysql mbstring zip gd xml bcmath \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# Install Composer
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer

WORKDIR /app

# Copy application source
COPY . /app

# Install production PHP dependencies
RUN composer install --no-dev --optimize-autoloader --no-interaction --no-progress

# Prepare runtime directories & Linux-safe entrypoint permissions
RUN mkdir -p /app/storage/framework/sessions \
             /app/storage/framework/views \
             /app/storage/framework/cache \
             /app/storage/logs \
             /app/storage/app/backups \
             /app/public/uploads/avatars \
             /app/public/uploads/branding \
             /app/public/uploads/products \
             /app/public/uploads/receipts \
             /app/public/uploads/tickets \
    && sed -i 's/\r$//' /app/docker/start.sh \
    && chmod +x /app/docker/start.sh \
    && chmod -R 775 /app/storage /app/bootstrap/cache /app/public/uploads

EXPOSE 8080

CMD ["/app/docker/start.sh"]

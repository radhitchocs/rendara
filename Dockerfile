# ==========================================
# Stage 1: Build Frontend Assets
# ==========================================
FROM node:20-alpine AS frontend
WORKDIR /app

COPY package.json package-lock.json ./
RUN npm ci

COPY vite.config.js tailwind.config.js* postcss.config.js* ./
COPY resources ./resources

RUN npm run build

# ==========================================
# Stage 2: Install PHP Composer Dependencies
# ==========================================
FROM composer:2 AS vendor
WORKDIR /app

COPY composer.json composer.lock ./
RUN composer install \
    --no-dev \
    --no-interaction \
    --prefer-dist \
    --optimize-autoloader \
    --no-scripts \
    --ignore-platform-reqs

# ==========================================
# Stage 3: Production Runtime (Alpine)
# ==========================================
FROM php:8.3-fpm-alpine AS runtime

# Install system dependencies & PostgreSQL / ICU libraries
RUN apk add --no-cache \
    nginx \
    supervisor \
    postgresql-dev \
    icu-dev \
    libzip-dev \
    curl \
    su-exec

# Install PHP extensions
RUN docker-php-ext-install -j$(nproc) \
    pdo \
    pdo_pgsql \
    pgsql \
    intl \
    bcmath \
    opcache \
    zip

# Create application user & group
ARG USER=rendara
ARG UID=1000
RUN adduser -D -u ${UID} -h /var/www/html ${USER}

WORKDIR /var/www/html

# Copy PHP and Nginx configurations
COPY docker/php.ini /usr/local/etc/php/conf.d/custom.ini
COPY docker/nginx.conf /etc/nginx/nginx.conf
COPY docker/supervisord.conf /etc/supervisord.conf
COPY docker/entrypoint.sh /usr/local/bin/entrypoint.sh

RUN chmod +x /usr/local/bin/entrypoint.sh

# Copy application source code
COPY --chown=${USER}:${USER} . /var/www/html

# Copy vendor dependencies from stage 2
COPY --chown=${USER}:${USER} --from=vendor /app/vendor /var/www/html/vendor

# Copy compiled frontend assets from stage 1
COPY --chown=${USER}:${USER} --from=frontend /app/public/build /var/www/html/public/build

# Setup storage & cache permissions
RUN mkdir -p /var/www/html/storage /var/www/html/bootstrap/cache /var/log/supervisor /var/run/nginx \
    && chown -R ${USER}:${USER} /var/www/html/storage /var/www/html/bootstrap/cache /var/lib/nginx /var/log/nginx /var/run/nginx /var/log/supervisor \
    && chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

# Expose default port
EXPOSE 8080
ENV PORT=8080

HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD curl -f http://127.0.0.1:${PORT}/ || exit 1

ENTRYPOINT ["/usr/local/bin/entrypoint.sh"]
CMD ["/usr/bin/supervisord", "-c", "/etc/supervisord.conf"]

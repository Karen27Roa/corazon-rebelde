FROM node:20-alpine AS node-build

WORKDIR /app
COPY package.json package-lock.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.2-fpm

# 🆕 nodejs, npm y chromium: necesarios para el servicio de WhatsApp (whatsapp-web.js)
RUN apt-get update && apt-get install -y \
    nginx supervisor unzip git libpng-dev libonig-dev libxml2-dev libzip-dev \
    nodejs npm chromium fonts-liberation \
    && docker-php-ext-install pdo pdo_mysql mbstring exif pcntl bcmath gd zip \
    && apt-get clean && rm -rf /var/lib/apt/lists/*

# 🆕 WhatsApp usa el Chromium del sistema en vez de descargar el suyo
ENV PUPPETEER_SKIP_DOWNLOAD=true \
    PUPPETEER_EXECUTABLE_PATH=/usr/bin/chromium

COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

WORKDIR /var/www/html
COPY --from=node-build /app .

# Use a clean .env for build (production env vars come from Dokploy at runtime)
RUN cp .env.example .env && sed -i 's/APP_ENV=local/APP_ENV=production/' .env && echo 'APP_KEY=base64:placeholder' >> .env

RUN composer install --no-dev --optimize-autoloader --no-interaction \
    && mkdir -p storage/app/google-calendar storage/framework/{sessions,views,cache} storage/logs \
    && echo '{"type":"service_account"}' > storage/app/google-calendar/service-account-credentials.json \
    && php artisan storage:link 2>/dev/null || true \
    && chown -R www-data:www-data storage bootstrap/cache

# 🆕 Instala las dependencias del servicio de WhatsApp
RUN cd wa-servicio && rm -rf node_modules && npm install --omit=dev

COPY docker/nginx.conf /etc/nginx/sites-available/default
COPY docker/supervisord.conf /etc/supervisor/conf.d/supervisord.conf
COPY docker/start.sh /start.sh
RUN chmod +x /start.sh

EXPOSE 80

CMD ["/start.sh"]
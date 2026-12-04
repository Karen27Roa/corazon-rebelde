#!/bin/sh
# Wait for MySQL to be ready before starting
echo "=== Starting Corazon Rebelde ==="
echo "Waiting for MySQL to be ready..."
for i in $(seq 1 30); do
  if php artisan tinker --execute="DB::connection()->getPdo();" 2>/dev/null; then
    echo "MySQL is ready!"
    break
  fi
  echo "Waiting... ($i/30)"
  sleep 2
done

# Credenciales reales de Google Calendar (vienen de la variable GOOGLE_CALENDAR_JSON en Render)
if [ -n "$GOOGLE_CALENDAR_JSON" ]; then
  mkdir -p /var/www/html/storage/app/google-calendar
  printf '%s' "$GOOGLE_CALENDAR_JSON" > /var/www/html/storage/app/google-calendar/service-account-credentials.json
  echo "Credenciales de Google Calendar listas"
fi

php artisan optimize:clear 2>&1
php artisan migrate --force 2>&1 || echo "WARNING: Migrations failed, continuing..."
php artisan db:seed --class=AdminSeeder --force 2>&1 || echo "WARNING: Admin seeder failed, continuing..."
php artisan db:seed --class=ServiciosSeeder --force 2>&1 || echo "WARNING: Servicios seeder failed, continuing..."

# Permisos: los comandos de arriba corren como root y crean archivos que la página
# (www-data) luego no puede escribir. Esto le devuelve el permiso a la página.
mkdir -p /var/www/html/storage/logs
touch /var/www/html/storage/logs/laravel.log
chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache
chmod -R 775 /var/www/html/storage /var/www/html/bootstrap/cache

exec supervisord -c /etc/supervisor/conf.d/supervisord.conf
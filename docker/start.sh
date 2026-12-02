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

php artisan optimize:clear 2>&1
php artisan migrate --force 2>&1 || echo "WARNING: Migrations failed, continuing..."
php artisan db:seed --class=AdminSeeder --force 2>&1 || echo "WARNING: Admin seeder failed, continuing..."
exec supervisord -c /etc/supervisor/conf.d/supervisord.conf

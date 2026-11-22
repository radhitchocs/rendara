#!/bin/sh
set -e

# Substitute PORT into Nginx config if custom port provided
if [ -n "$PORT" ] && [ "$PORT" != "8080" ]; then
    sed -i "s/listen 8080/listen $PORT/g" /etc/nginx/nginx.conf
fi

echo "==> Menyiapkan Cache Konfigurasi & Rute Laravel..."
su-exec rendara php artisan config:cache || true
su-exec rendara php artisan route:cache || true
su-exec rendara php artisan view:cache || true

# Pastikan symbolic link storage publik terhubung
su-exec rendara php artisan storage:link --quiet || true

# Jalankan migrasi database otomatis jika diaktifkan di platform deployment (misal Supabase / Suga)
if [ "$RUN_MIGRATIONS" = "true" ]; then
    echo "==> Menjalankan migrasi database PostgreSQL..."
    su-exec rendara php artisan migrate --force
fi

if [ "$SEED_DATABASE" = "true" ]; then
    echo "==> Melakukan seeding database awal..."
    su-exec rendara php artisan db:seed --force
fi

echo "==> Rendara Container siap melayani traffic di port ${PORT:-8080}."

exec "$@"

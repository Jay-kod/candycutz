#!/bin/sh
set -e
# Render/Railway provides $PORT. Locally it defaults to 10000.
export SERVER_NAME=":${PORT:-10000}"

# Scale FrankenPHP PHP thread pool above the default 2*CPU (4 threads) so concurrent
# requests, uploads, and SSE streams do not starve bookings/auth/payments under load.
if [ -z "${FRANKENPHP_CONFIG:-}" ]; then
  export FRANKENPHP_CONFIG="num_threads ${FRANKENPHP_NUM_THREADS:-16}
max_threads ${FRANKENPHP_MAX_THREADS:-32}"
fi

php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache

mkdir -p /app/storage/app/public /app/storage/app/private /app/storage/app/receipts /app/storage/app/backups
# One-time migration for directories that previously lived at the volume root (/app/storage/app/public)
for legacy_dir in uploads settings testimonials about hero services gallery user-media images; do
  if [ -d "/app/storage/app/${legacy_dir}" ]; then
    mkdir -p "/app/storage/app/public/${legacy_dir}"
    cp -rn "/app/storage/app/${legacy_dir}/." "/app/storage/app/public/${legacy_dir}/" 2>/dev/null || true
    rm -rf "/app/storage/app/${legacy_dir}"
  fi
done
if [ -d /app/docker/seed-storage ]; then
  cp -rn /app/docker/seed-storage/. /app/storage/app/public/ 2>/dev/null || true
fi
if [ -d /app/public/storage ] && [ ! -L /app/public/storage ]; then
  rm -rf /app/public/storage
fi
php artisan storage:link --force || ln -sfn /app/storage/app/public /app/public/storage
chown -R www-data:www-data /app/storage/app || true

# Migrations on boot are acceptable for a single-instance demo only
# (Render's free plan has no pre-deploy command). Controlled by an env flag.
if [ "${RUN_MIGRATIONS:-true}" = "true" ]; then
  php artisan migrate --force
  php artisan security:encrypt-existing-records || true
fi

if [ "${RUN_SEEDERS:-false}" = "true" ]; then
  for seeder in KeffiOperationsSeeder ServiceCategorySeeder ServiceSeeder UserSeeder WebUserSeeder WorkingHourSeeder SettingSeeder AnimationSettingsSeeder SampleTestimonialsSeeder BlogSeeder DemoCatalogSeeder FacilitySeeder; do
    php artisan db:seed --class="Database\\Seeders\\${seeder}" --force
  done
fi

# Background queue worker for queued listeners, mail and push jobs.
# Restarts automatically if it exits. Disable with RUN_QUEUE_WORKER=false.
if [ "${RUN_QUEUE_WORKER:-true}" = "true" ]; then
  (
    while true; do
      php artisan queue:work --sleep=3 --tries=3 --backoff=10 --timeout=90 --max-jobs=500 --max-time=3600 --memory=192 || true
      sleep 2
    done
  ) &
fi

# Background Laravel scheduler for backups, reminders, draft sweeper, and reconciliation.
# Restarts automatically if it exits. Disable with RUN_SCHEDULER=false.
if [ "${RUN_SCHEDULER:-true}" = "true" ]; then
  (
    while true; do
      php artisan schedule:work || true
      sleep 5
    done
  ) &
fi

exec frankenphp run --config /etc/caddy/Caddyfile --adapter caddyfile

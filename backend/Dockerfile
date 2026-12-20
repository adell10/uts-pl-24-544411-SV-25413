# Laravel + FrankenPHP, versi P12 (dikeraskan)
# - versi image dikunci (bukan latest)
# - varian alpine (lebih kecil, paket lebih sedikit = celah lebih sedikit)
# - aplikasi jalan sebagai user biasa "app", bukan root
# - composer hanya ada di tahap build, tidak ikut ke image akhir

# ---------- Tahap 1: ambil dependency PHP dengan composer ----------
FROM composer:2.8.12 AS vendor
WORKDIR /app
COPY composer.json composer.lock ./
# --ignore-platform-reqs: ekstensi PHP dicek di image akhir, bukan di image composer
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist \
      --no-interaction --no-progress --ignore-platform-reqs
COPY . .
RUN composer dump-autoload --optimize --no-dev

# ---------- Tahap 2: image yang benar-benar dijalankan ----------
FROM dunglas/frankenphp:1.13.6-php8.4.28-alpine

# Bagian yang butuh root dikerjakan di sini, SEBELUM pindah ke user biasa
# apk upgrade: pasang tambalan keamanan paket Alpine (busybox, libxml2, sqlite, dll.)
RUN apk upgrade --no-cache \
    && install-php-extensions pdo_mysql zip intl opcache pcntl apcu \
    && addgroup -S app \
    && adduser -S -G app -h /home/app app \
    && chown -R app:app /data/caddy /config/caddy /app

WORKDIR /app

# Kode + vendor langsung dimiliki user "app" (tidak perlu chmod 777 / chown -R)
COPY --chown=app:app --from=vendor /app /app

USER app

RUN php artisan package:discover --ansi \
    && mkdir -p storage/framework/cache storage/framework/sessions \
                storage/framework/views storage/logs bootstrap/cache \
    && chmod +x docker/entrypoint.sh

# Tidak ada nilai rahasia di sini: APP_KEY, DB_PASSWORD, dll. dikirim lewat environment saat container jalan.
ENV APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stdout

# Port di atas 1024, jadi user biasa boleh membukanya
EXPOSE 8000

ENTRYPOINT ["/app/docker/entrypoint.sh"]
CMD ["frankenphp", "run", "--config", "/app/docker/Caddyfile"]

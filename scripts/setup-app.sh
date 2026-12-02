#!/usr/bin/env bash
# Mengisi app/.env dengan koneksi DB & WooCommerce dari .env root, lalu migrasi.
set -euo pipefail
cd "$(dirname "$0")/.."
set -a; . ./.env; set +a
cd app
[ -f .env ] || cp .env.example .env
setenv() { if grep -q "^#\? \?$1=" .env; then sed -i "s|^#\? \?$1=.*|$1=$2|" .env; else echo "$1=$2" >> .env; fi; }
setenv APP_NAME Roselover
setenv APP_URL "$FRONTEND_URL"
setenv APP_LOCALE id
setenv APP_FALLBACK_LOCALE en
setenv DB_CONNECTION mariadb
setenv DB_HOST 127.0.0.1
setenv DB_PORT 3307
setenv DB_DATABASE roselover
setenv DB_USERNAME roselover
setenv DB_PASSWORD "$APP_DB_PASSWORD"
setenv MAIL_MAILER log
setenv WC_URL "$WP_URL"
setenv WC_WEBHOOK_SECRET "$WC_WEBHOOK_SECRET"
grep -q '^APP_KEY=base64' .env || php artisan key:generate
php artisan config:clear
php artisan migrate --force

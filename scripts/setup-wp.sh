#!/usr/bin/env bash
# Menyalakan dan mengonfigurasi WordPress + WooCommerce lokal. Aman dijalankan ulang.
set -euo pipefail
cd "$(dirname "$0")/.."
export MSYS_NO_PATHCONV=1
bash scripts/setup-env.sh
set -a; . ./.env; set +a

docker compose up -d --wait db
docker compose up -d wordpress
wp() { docker compose run --rm -T -e WC_WEBHOOK_URL="$WC_WEBHOOK_URL" -e WC_WEBHOOK_SECRET="$WC_WEBHOOK_SECRET" -e HOME=/tmp wpcli wp "$@"; }

# tunggu entrypoint WordPress menyalin core
for _ in $(seq 1 30); do docker compose exec -T wordpress test -f /var/www/html/wp-config.php && break; sleep 2; done

if ! wp core is-installed 2>/dev/null; then
  wp core install --url="$WP_URL" --title="Roselover CMS" --admin_user="$WP_ADMIN_USER" \
    --admin_password="$WP_ADMIN_PASSWORD" --admin_email="$WP_ADMIN_EMAIL" --skip-email
fi
wp language core install id_ID --activate
wp option update timezone_string Asia/Jakarta
wp theme activate roselover-headless
wp plugin is-installed woocommerce || wp plugin install woocommerce --version=11.3.1
wp plugin is-installed limit-login-attempts-reloaded || wp plugin install limit-login-attempts-reloaded --version=3.4.11
wp plugin activate woocommerce limit-login-attempts-reloaded
wp language plugin install woocommerce id_ID || true
wp plugin delete akismet hello 2>/dev/null || true

# permalink + .htaccess (termasuk penerusan header Authorization)
docker compose run --rm -T -e HOME=/tmp wpcli sh -c "printf 'apache_modules:\n  - mod_rewrite\n' > /tmp/wp-cli.yml && WP_CLI_CONFIG_PATH=/tmp/wp-cli.yml wp rewrite structure '/%postname%/' --hard"

# app/.env belum punya kunci -> buat ulang (secret lama tidak bisa dibaca kembali)
rotate=""; grep -qs "^WC_CONSUMER_KEY=ck_" app/.env || rotate=1
out="$(docker compose run --rm -T -e WC_WEBHOOK_URL="$WC_WEBHOOK_URL" -e WC_WEBHOOK_SECRET="$WC_WEBHOOK_SECRET" -e ROTATE_KEY="$rotate" -e HOME=/tmp wpcli wp eval-file /setup/configure.php)"
wp eval-file /setup/seed-dummy.php --user="$WP_ADMIN_USER"
docker compose up -d wpcron

# Kunci API hanya ditulis ke app/.env (sisi server), tidak pernah ke layar.
if grep -q '^WC_CONSUMER_KEY=' <<<"$out"; then
  mkdir -p app; touch app/.env
  sed -i '/^WC_CONSUMER_/d' app/.env
  grep '^WC_CONSUMER_' <<<"$out" >> app/.env
  echo "Consumer Key/Secret baru disimpan ke app/.env"
fi
echo "WordPress siap: $WP_URL/wp-admin (kredensial di .env)"

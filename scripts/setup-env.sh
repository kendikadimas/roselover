#!/usr/bin/env bash
# Membuat .env root dengan secret acak. Tidak menimpa .env yang sudah ada.
set -euo pipefail
cd "$(dirname "$0")/.."
[ -f .env ] && { echo ".env sudah ada, tidak diubah."; exit 0; }
rand() { openssl rand -hex 18; }
cat > .env <<EOF
DB_ROOT_PASSWORD=$(rand)
WP_DB_PASSWORD=$(rand)
APP_DB_PASSWORD=$(rand)
WP_ADMIN_USER=rl-$(openssl rand -hex 3)
WP_ADMIN_PASSWORD=$(rand)
WP_ADMIN_EMAIL=admin@roselover.test
WP_URL=http://localhost:8080
FRONTEND_URL=http://localhost:8000
WC_WEBHOOK_URL=http://host.docker.internal:8000/webhooks/woocommerce
WC_WEBHOOK_SECRET=$(rand)
EOF
echo ".env dibuat."

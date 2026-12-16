#!/usr/bin/env bash
# Deploy / update KIB English di server (VPS atau hosting dengan SSH).
# Jalankan dari folder project:  bash deploy.sh
# Sebelum pertama kali: siapkan .env (lihat .env.production.example) dan baca DEPLOY.md.
set -euo pipefail

cd "$(dirname "$0")"

if [ ! -f .env ]; then
    echo "File .env belum ada. Salin dari .env.production.example lalu isi dulu." >&2
    exit 1
fi

if grep -qE '^APP_DEBUG=true' .env; then
    echo "APP_DEBUG=true di .env. Ubah ke false sebelum deploy ke produksi." >&2
    exit 1
fi

echo "==> Mode maintenance"
php artisan down --retry=15 || true
trap 'php artisan up' EXIT

echo "==> Ambil kode terbaru"
git pull --ff-only

echo "==> Dependensi PHP (tanpa paket development)"
composer install --no-dev --optimize-autoloader --no-interaction --prefer-dist

if ! grep -qE '^APP_KEY=base64:' .env; then
    php artisan key:generate --force
fi

echo "==> Build aset (JS/CSS/PWA)"
if command -v npm >/dev/null 2>&1; then
    npm ci --no-audit --no-fund
    npm run build
    rm -rf node_modules
elif [ -f public/build/manifest.json ]; then
    echo "npm tidak ada di server: memakai public/build yang sudah diunggah."
else
    echo "npm tidak ada dan public/build belum diunggah. Lihat DEPLOY.md bagian 'Tanpa Node.js'." >&2
    exit 1
fi

echo "==> Database"
php artisan migrate --force

echo "==> Storage & cache"
php artisan storage:link || true
php artisan optimize
php artisan filament:optimize

echo "==> Restart queue worker"
php artisan queue:restart

echo "Selesai."

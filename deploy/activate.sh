#!/usr/bin/env bash
set -Eeuo pipefail
[[ $EUID == 0 ]] || exit 1
cd /srv/kantin-nav
[[ -f .env && -f /etc/nginx/sites-available/kantin-nav ]] || exit 1
if [[ $(mysql -N kantin_nav -e 'SELECT COUNT(*) FROM users') == 0 ]]; then
    runuser -u www-data -- php8.4 deploy/create-admin.php
fi
if [[ $(mysql -N kantin_nav -e 'SELECT COUNT(*) FROM products') == 0 ]]; then
    read -rp 'Ketik KATALOG BARU untuk memuat stok contoh. Jika akan migrasi data lokal, tekan Enter untuk berhenti. ' choice
    [[ $choice == 'KATALOG BARU' ]] || exit 1
    runuser -u www-data -- php8.4 artisan db:seed --force
fi
runuser -u www-data -- php8.4 artisan config:cache
runuser -u www-data -- php8.4 artisan view:cache
if ! systemctl is-active --quiet kantin-wa.service && [[ ! -f /var/lib/kantin-bot/auth_session/creds.json ]]; then
    echo 'Pindai QR di terminal pribadi. Tekan Ctrl+C setelah terhubung, lalu jalankan aktivasi lagi.'
    cd whatsapp-bot
    exec runuser -u kantinbot -- /usr/bin/node src/index.js
fi
systemctl enable --now kantin-wa.service
for attempt in {1..30}; do
    if curl -fsS http://127.0.0.1:3001/health 2>/dev/null | grep -q '"whatsapp_connected":true'; then break; fi
    sleep 2
done
curl -fsS http://127.0.0.1:3001/health | grep -q '"whatsapp_connected":true' || { echo 'WhatsApp belum terhubung.'; exit 1; }
site=/etc/nginx/sites-enabled/kantin-nav
[[ -L $site ]] || ln -s /etc/nginx/sites-available/kantin-nav "$site"
nginx -t
systemctl reload nginx
host=$(sed -n 's|^APP_URL=https://||p' .env)
for path in /up / /admin/login; do
    curl -fsS --resolve "$host:443:127.0.0.1" "https://$host$path" -o /dev/null
done
systemctl enable --now kantin-scheduler.timer
echo "Kantin Nav aktif di https://$host. Uji juga dari perangkat lain."

#!/usr/bin/env bash
# First installation on a dedicated Ubuntu 24.04 VM, from the extracted release.
set -Eeuo pipefail
export DEBIAN_FRONTEND=noninteractive
[[ $EUID == 0 ]] || { echo 'Jalankan melalui sudo.'; exit 1; }
source /etc/os-release
[[ $ID == ubuntu && $VERSION_ID == 24.04 ]] || { echo 'Butuh Ubuntu 24.04.'; exit 1; }
cd "$(dirname "$0")/.."
[[ -f public/build/manifest.json && -f whatsapp-bot/package-lock.json && ! -e .env ]] || exit 1
root=/srv/kantin-nav
if [[ -e $root || -e /etc/nginx/sites-available/kantin-nav || -e /var/lib/kantin-bot ]]; then
    echo 'Instalasi sudah ada. Tidak ada data yang ditimpa.'
    exit 1
fi
read -rp 'IPv4 publik VPS: ' host
python3 -c 'import ipaddress,sys; sys.exit(0 if ipaddress.IPv4Address(sys.argv[1]).is_global else 1)' "$host"
read -rp 'Nomor tujuan WhatsApp (awalan 62): ' owner
[[ $owner =~ ^62[0-9]{8,13}$ ]] || { echo 'Nomor tidak valid.'; exit 1; }
read -rp 'Email untuk sertifikat HTTPS: ' contact
[[ $contact == *@*.* ]] || exit 1
apt-get update
apt-get install -y software-properties-common ca-certificates curl gnupg snapd iptables-persistent
add-apt-repository -y ppa:ondrej/php
curl -fsSL https://deb.nodesource.com/gpgkey/nodesource-repo.gpg.key | gpg --dearmor --yes -o /etc/apt/keyrings/nodesource.gpg
echo 'deb [signed-by=/etc/apt/keyrings/nodesource.gpg] https://deb.nodesource.com/node_22.x nodistro main' >/etc/apt/sources.list.d/kantin-node.list
apt-get update
apt-get install -y nginx mysql-server php8.4-cli php8.4-fpm php8.4-mysql php8.4-xml \
    php8.4-mbstring php8.4-zip php8.4-gd php8.4-curl php8.4-intl unzip composer nodejs
node -e "if (parseInt(process.versions.node)<22) process.exit(1)"
systemctl enable --now mysql php8.4-fpm nginx
[[ -z $(mysql -N -e "SELECT SCHEMA_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='kantin_nav'") ]] || { echo 'Database sudah ada.'; exit 1; }
# Open only the two web ports. Preserve SSH and Oracle platform firewall rules.
for port in 80 443; do
    iptables -C INPUT -p tcp --dport "$port" -j ACCEPT 2>/dev/null || iptables -I INPUT -p tcp --dport "$port" -j ACCEPT
done
netfilter-persistent save
install -d -m 755 /var/www/kantin-acme
cat >/etc/nginx/conf.d/kantin-acme.conf <<EOF
server {
    listen 80;
    server_name $host;
    location /.well-known/acme-challenge/ { root /var/www/kantin-acme; }
    location / { return 308 https://$host\$request_uri; }
}
EOF
nginx -t
systemctl reload nginx
snap list certbot >/dev/null 2>&1 || snap install --classic certbot
/snap/bin/certbot certonly --webroot -w /var/www/kantin-acme --cert-name kantin-nav \
    --preferred-profile shortlived --ip-address "$host" --email "$contact"
install -d /etc/letsencrypt/renewal-hooks/deploy
printf '%s\n' '#!/bin/sh' 'nginx -t && systemctl reload nginx' >/etc/letsencrypt/renewal-hooks/deploy/kantin-nav
chmod 755 /etc/letsencrypt/renewal-hooks/deploy/kantin-nav

useradd --system --create-home --home-dir /var/lib/kantin-bot --shell /usr/sbin/nologin kantinbot
chmod 700 /var/lib/kantin-bot
install -d "$root"
cp -R app bootstrap config database deploy public resources routes whatsapp-bot artisan composer.json composer.lock "$root/"
cd "$root"
mkdir -p bootstrap/cache storage/app/{public,private} storage/framework/{views,cache/data,sessions} storage/logs
chown -R www-data:www-data "$root"
chown -R kantinbot:kantinbot whatsapp-bot
chmod 750 whatsapp-bot
runuser -u www-data -- env COMPOSER_HOME=/tmp/kantin-composer php8.4 /usr/bin/composer install \
    --no-dev --prefer-dist --no-interaction --no-scripts --optimize-autoloader
(cd whatsapp-bot && runuser -u kantinbot -- npm ci --omit=dev --ignore-scripts --no-fund --no-audit)
chown -R root:root app bootstrap config database deploy public resources routes artisan composer.json composer.lock vendor
chown -R www-data:www-data bootstrap/cache
chown -R root:kantinbot whatsapp-bot
chmod 750 whatsapp-bot
umask 077
dbpass=$(openssl rand -hex 24)
webhook=$(openssl rand -hex 32)
appkey=$(openssl rand -base64 32)
cat >.env <<EOF
APP_NAME="Kantin Nav"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$appkey
APP_URL=https://$host
APP_LOCALE=id
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=kantin_nav
DB_USERNAME=kantin_nav
DB_PASSWORD=$dbpass
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true
SESSION_LIFETIME=120
CACHE_STORE=database
QUEUE_CONNECTION=sync
LOG_CHANNEL=daily
LOG_LEVEL=warning
WHATSAPP_BOT_URL=http://127.0.0.1:3001
WHATSAPP_WEBHOOK_TOKEN=$webhook
WHATSAPP_OWNER_NUMBER=$owner
WHATSAPP_TIMEOUT=12
WHATSAPP_MAX_RETRIES=3
EOF
cat >whatsapp-bot/.env <<EOF
PORT=3001
WEBHOOK_SECRET=$webhook
OWNER_WHATSAPP_NUMBER=$owner
AUTH_SESSION_DIR=/var/lib/kantin-bot/auth_session
DELIVERY_STORE_DIR=/var/lib/kantin-bot/data
EOF
chgrp www-data .env
chgrp kantinbot whatsapp-bot/.env
chmod 640 .env whatsapp-bot/.env
mysql <<EOF
CREATE DATABASE kantin_nav CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'kantin_nav'@'127.0.0.1' IDENTIFIED BY '$dbpass';
GRANT ALL ON kantin_nav.* TO 'kantin_nav'@'127.0.0.1';
EOF
unset dbpass webhook appkey
umask 022
runuser -u www-data -- php8.4 artisan package:discover
runuser -u www-data -- php8.4 artisan migrate --force
ln -s "$root/storage/app/public" public/storage
sed "s/__HOST__/$host/g" deploy/nginx.conf >/etc/nginx/sites-available/kantin-nav
for unit in wa.service scheduler.timer scheduler.service; do
    install -m 644 "deploy/$unit" "/etc/systemd/system/kantin-$unit"
done
systemctl daemon-reload
echo 'Server disiapkan. Aplikasi belum dibuka ke publik. Lanjutkan tahap aktivasi.'

#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Skrip Setup Otomatis CBT di Linux Debian VHD (VirtualBox Offline / LAN)
# Jalankan sebagai root: sudo bash deploy/debian-vhd/setup-vhd.sh
# ==============================================================================

APP_DIR="${APP_DIR:-/var/www/cbt}"
DB_NAME="${DB_NAME:-cbtv2}"
DB_USER="${DB_USER:-cbt}"
DB_PASS="${DB_PASS:-cbtpassword}"
SEED_DEMO="${SEED_DEMO:-false}"

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan skrip ini sebagai root (sudo bash $0)"
    exit 1
fi

echo "==> [1/6] Memasang Nginx, PHP-FPM, MariaDB, dan Redis..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq \
    nginx mariadb-server redis-server curl unzip acl \
    php-fpm php-cli php-mysql php-redis php-mbstring php-xml \
    php-curl php-zip php-gd php-intl php-bcmath php-opcache

PHP_VER=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')
PHP_FPM_SERVICE="php${PHP_VER}-fpm"
PHP_SOCK="/run/php/php${PHP_VER}-fpm.sock"

echo "==> [2/6] Menyiapkan direktori aplikasi di ${APP_DIR}..."
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "${SCRIPT_DIR}/../.." && pwd)"

if [[ "$REPO_ROOT" != "$APP_DIR" ]]; then
    mkdir -p "$APP_DIR"
    cp -a "${REPO_ROOT}/." "$APP_DIR/"
fi

cd "$APP_DIR"

if [[ ! -d "$APP_DIR/vendor" || ! -f "$APP_DIR/public/build/manifest.json" ]]; then
    echo "PERINGATAN: Folder vendor/ atau public/build/ belum lengkap."
    echo "Pastikan sebelumnya sudah menjalankan 'composer install --no-dev --optimize-autoloader' dan 'npm run build' sebelum memindah ke VHD offline."
fi

echo "==> [3/6] Membuat database MariaDB & akun ${DB_USER}..."
systemctl enable --now mariadb
mariadb -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
mariadb -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';"
mariadb -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';"
mariadb -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';"
mariadb -e "FLUSH PRIVILEGES;"

echo "==> [4/6] Menyiapkan .env, key aplikasi, storage link, dan migrasi..."
if [[ ! -f "$APP_DIR/.env" ]]; then
    cp "$APP_DIR/.env.vhd.example" "$APP_DIR/.env"
fi

sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" "$APP_DIR/.env"
sed -i "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" "$APP_DIR/.env"
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" "$APP_DIR/.env"

if grep -qE '^APP_KEY=$' "$APP_DIR/.env"; then
    php artisan key:generate --force
fi

chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"

sudo -u www-data php artisan storage:link --force 2>/dev/null || sudo -u www-data php artisan storage:link || true
sudo -u www-data php artisan migrate --force

if [[ "$SEED_DEMO" == "true" ]]; then
    sudo -u www-data php artisan db:seed --force
else
    sudo -u www-data php artisan db:seed --class=AdminOnlySeeder --force
fi

echo "==> [5/6] Mengonfigurasi Nginx, PHP-FPM, OPcache & Auto-Sync IP saat boot..."
cat > /etc/nginx/sites-available/cbt <<NGINX_CONF
server {
    listen 80 default_server;
    server_name _;
    root ${APP_DIR}/public;
    index index.php;

    charset utf-8;
    client_max_body_size 32M;

    gzip on;
    gzip_vary on;
    gzip_proxied any;
    gzip_comp_level 5;
    gzip_types text/plain text/css application/json application/javascript text/xml application/xml image/svg+xml font/woff2;

    location ^~ /build/assets/ {
        expires 1y;
        access_log off;
        add_header Cache-Control "public, max-age=31536000, immutable";
        try_files \$uri =404;
    }

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    location ~ \.php$ {
        fastcgi_pass unix:${PHP_SOCK};
        fastcgi_index index.php;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_read_timeout 60s;
        fastcgi_buffers 16 16k;
        fastcgi_buffer_size 32k;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX_CONF

rm -f /etc/nginx/sites-enabled/default
ln -sf /etc/nginx/sites-available/cbt /etc/nginx/sites-enabled/cbt

cat > "/etc/php/${PHP_VER}/fpm/conf.d/99-cbt-opcache.ini" <<'PHP_INI'
memory_limit = 256M
upload_max_filesize = 32M
post_max_size = 32M
max_execution_time = 60
opcache.enable = 1
opcache.memory_consumption = 256
opcache.interned_strings_buffer = 32
opcache.max_accelerated_files = 20000
opcache.validate_timestamps = 0
PHP_INI

install -m 755 "${APP_DIR}/deploy/debian-vhd/cbt-sync-ip.sh" /usr/local/bin/cbt-sync-ip.sh
install -m 644 "${APP_DIR}/deploy/debian-vhd/cbt-auto-ip.service" /etc/systemd/system/cbt-auto-ip.service

echo "==> [6/6] Mengaktifkan auto-start saat VHD boot & optimasi Laravel..."
systemctl daemon-reload
systemctl enable --now redis-server
systemctl enable --now "$PHP_FPM_SERVICE"
systemctl enable cbt-auto-ip.service
systemctl start cbt-auto-ip.service || true
sudo -u www-data php artisan optimize
nginx -t
systemctl enable --now nginx
systemctl reload nginx

LAN_IP=$(grep -E '^APP_URL=' "$APP_DIR/.env" | cut -d'=' -f2-)
echo ""
echo "=================================================================="
echo " CBT Debian VHD siap! Otomatis aktif setiap VirtualBox menyala."
echo " Alamat akses LAN: ${LAN_IP}"
echo "=================================================================="

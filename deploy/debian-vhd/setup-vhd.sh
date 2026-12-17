#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Skrip Setup Otomatis CBT v3 di Linux Debian VHD (VirtualBox Offline / LAN)
# Jalankan sebagai root: sudo bash deploy/debian-vhd/setup-vhd.sh
# Opsi environment:
#   USE_REDIS=false   -> jalankan tanpa Redis (session/cache file)
#   SEED_DEMO=true    -> isi dataset demo lengkap (default: AdminOnlySeeder)
# ==============================================================================

APP_DIR="${APP_DIR:-/var/www/cbt}"
DB_NAME="${DB_NAME:-cbtv3}"
DB_USER="${DB_USER:-cbt}"
DB_PASS="${DB_PASS:-cbtpassword}"
SEED_DEMO="${SEED_DEMO:-false}"
USE_REDIS="${USE_REDIS:-true}"

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan skrip ini sebagai root (sudo bash $0)"
    exit 1
fi

echo "==> [1/6] Memasang Nginx, MariaDB, dan dependensi dasar..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq nginx mariadb-server curl unzip acl ca-certificates lsb-release gnupg2

if [[ "$USE_REDIS" == "true" ]]; then
    apt-get install -y -qq redis-server
fi

# Pastikan PHP >= 8.3 (Laravel 13 membutuhkan PHP 8.3+; Debian 12 default-nya PHP 8.2)
NEED_SURY=false
if command -v php >/dev/null 2>&1; then
    if ! php -r 'exit(version_compare(PHP_VERSION, "8.3.0", ">=") ? 0 : 1);'; then
        NEED_SURY=true
    fi
else
    # Cek versi kandidat php-cli di repo bawaan Debian
    CANDIDATE_VER=$(apt-cache policy php-cli | awk '/Candidate:/ {print $2}' | grep -oE '[0-9]+\.[0-9]+' | head -n1 || true)
    if [[ -z "$CANDIDATE_VER" ]] || awk "BEGIN {exit !($CANDIDATE_VER < 8.3)}"; then
        NEED_SURY=true
    fi
fi

if [[ "$NEED_SURY" == "true" ]]; then
    echo "==> Menambahkan repositori Sury PHP 8.4 (PHP bawaan < 8.3)..."
    mkdir -p /etc/apt/keyrings
    curl -fsSL https://packages.sury.org/php/apt.gpg -o /etc/apt/keyrings/sury-php.gpg
    CODENAME=$(lsb_release -sc)
    echo "deb [signed-by=/etc/apt/keyrings/sury-php.gpg] https://packages.sury.org/php/ ${CODENAME} main" > /etc/apt/sources.list.d/sury-php.list
    apt-get update -qq
    PHP_PKG_PREFIX="php8.4"
else
    PHP_PKG_PREFIX="php"
fi

echo "==> Memasang PHP-FPM dan ekstensi yang dibutuhkan (${PHP_PKG_PREFIX})..."
apt-get install -y -qq \
    "${PHP_PKG_PREFIX}-fpm" "${PHP_PKG_PREFIX}-cli" "${PHP_PKG_PREFIX}-mysql" \
    "${PHP_PKG_PREFIX}-mbstring" "${PHP_PKG_PREFIX}-xml" "${PHP_PKG_PREFIX}-curl" \
    "${PHP_PKG_PREFIX}-zip" "${PHP_PKG_PREFIX}-gd" "${PHP_PKG_PREFIX}-intl" \
    "${PHP_PKG_PREFIX}-bcmath" "${PHP_PKG_PREFIX}-opcache"

if [[ "$USE_REDIS" == "true" ]]; then
    apt-get install -y -qq "${PHP_PKG_PREFIX}-redis"
fi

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

sed -i 's/\r$//' "$APP_DIR/.env"
sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" "$APP_DIR/.env"
sed -i "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" "$APP_DIR/.env"
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" "$APP_DIR/.env"

if [[ "$USE_REDIS" != "true" ]]; then
    sed -i "s|^CACHE_STORE=.*|CACHE_STORE=file|" "$APP_DIR/.env"
    sed -i "s|^SESSION_DRIVER=.*|SESSION_DRIVER=file|" "$APP_DIR/.env"
    sed -i "s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=sync|" "$APP_DIR/.env"
    sed -i "s|^CBT_SHARED_CACHE=.*|CBT_SHARED_CACHE=false|" "$APP_DIR/.env"
fi

if grep -qE '^APP_KEY=$' "$APP_DIR/.env"; then
    php artisan key:generate --force
fi

chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod 640 "$APP_DIR/.env"
chgrp www-data "$APP_DIR/.env"

sudo -u www-data php artisan config:clear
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

cat > "/etc/php/${PHP_VER}/fpm/pool.d/z-cbt-pool.conf" <<'POOL_INI'
[www]
pm = dynamic
pm.max_children = 60
pm.start_servers = 8
pm.min_spare_servers = 4
pm.max_spare_servers = 16
pm.max_requests = 500
POOL_INI

install -m 755 "${APP_DIR}/deploy/debian-vhd/cbt-sync-ip.sh" /usr/local/bin/cbt-sync-ip.sh
install -m 644 "${APP_DIR}/deploy/debian-vhd/cbt-auto-ip.service" /etc/systemd/system/cbt-auto-ip.service
sed -i 's/\r$//' /usr/local/bin/cbt-sync-ip.sh /etc/systemd/system/cbt-auto-ip.service

echo "==> [6/6] Mengaktifkan auto-start saat VHD boot & optimasi Laravel..."
systemctl daemon-reload
if [[ "$USE_REDIS" == "true" ]]; then
    systemctl enable --now redis-server
fi
systemctl enable --now "$PHP_FPM_SERVICE"
systemctl restart "$PHP_FPM_SERVICE"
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
echo " PHP: ${PHP_VER} | Redis: ${USE_REDIS} | DB: ${DB_NAME}"
echo " Alamat akses LAN: ${LAN_IP}"
echo "=================================================================="

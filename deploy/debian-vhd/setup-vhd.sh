#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Skrip Setup Otomatis CBT v3 di Linux VHDX (Ubuntu 24.04 LTS / Debian 12/13)
# Target stack: Laravel 13 • PHP 8.5 • MySQL/MariaDB • Redis • Nginx
# Jalankan sebagai root: sudo bash deploy/debian-vhd/setup-vhd.sh
# Opsi environment:
#   USE_REDIS=false        -> jalankan tanpa Redis (default: true)
#   SEED_DEMO=true         -> isi dataset demo lengkap (default: Smp2WonosariSeeder)
#   DB_ENGINE=mysql        -> pakai MySQL Server alih-alih MariaDB (default: mariadb)
#   PHP_TARGET=8.5         -> versi target PHP (default: 8.5; minimal >= 8.4.1)
#   CBT_LAN_INTERFACE=eth0 -> tentukan interface Ethernet khusus LAN Siswa (2 NIC)
# ==============================================================================

APP_DIR="${APP_DIR:-/var/www/cbt}"
DB_NAME="${DB_NAME:-cbtv3}"
DB_USER="${DB_USER:-cbt}"
DB_PASS="${DB_PASS:-cbtpassword}"
DB_ENGINE="${DB_ENGINE:-mariadb}"
PHP_TARGET="${PHP_TARGET:-8.5}"
SEED_DEMO="${SEED_DEMO:-false}"
USE_REDIS="${USE_REDIS:-true}"

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan skrip ini sebagai root (sudo bash $0)"
    exit 1
fi

OS_ID=$(. /etc/os-release 2>/dev/null && echo "${ID:-debian}" || echo "debian")
if [[ "$DB_ENGINE" == "mysql" ]]; then
    DB_PKG="mysql-server"
    DB_SVC="mysql"
    DB_CLI="mysql"
    DB_CNF_DIR="/etc/mysql/mysql.conf.d"
else
    DB_PKG="mariadb-server"
    DB_SVC="mariadb"
    DB_CLI="mariadb"
    DB_CNF_DIR="/etc/mysql/mariadb.conf.d"
fi

echo "==> [1/6] Memasang Nginx, ${DB_SVC}, Redis (${USE_REDIS}), dan dependensi dasar (${OS_ID})..."
export DEBIAN_FRONTEND=noninteractive
apt-get update -qq
apt-get install -y -qq nginx "$DB_PKG" ffmpeg curl unzip acl ca-certificates lsb-release gnupg2

if [[ "$USE_REDIS" == "true" ]]; then
    apt-get install -y -qq redis-server
fi

# Pasang Hyper-V Guest Integration Daemons & aktifkan bila tersedia
apt-get install -y -qq hyperv-daemons linux-cloud-tools-common 2>/dev/null || true
systemctl enable --now hyperv-daemons.service 2>/dev/null || true
systemctl enable --now hv-kvp-daemon.service hv-vss-daemon.service hv-fcopy-daemon.service 2>/dev/null || true

# Pastikan PHP >= 8.4.1 (target default PHP 8.5 sesuai spesifikasi Dinas Pendidikan)
NEED_PHP_REPO=false
if command -v php >/dev/null 2>&1; then
    if ! php -r 'exit(version_compare(PHP_VERSION, "8.4.1", ">=") ? 0 : 1);'; then
        NEED_PHP_REPO=true
    fi
else
    CANDIDATE_VER=$(apt-cache policy php-cli | awk '/Candidate:/ {print $2}' | grep -oE '[0-9]+\.[0-9]+' | head -n1 || true)
    if [[ -z "$CANDIDATE_VER" ]] || awk "BEGIN {exit !($CANDIDATE_VER < 8.4)}"; then
        NEED_PHP_REPO=true
    fi
fi

if [[ "$NEED_PHP_REPO" == "true" ]]; then
    if [[ "$OS_ID" == "ubuntu" ]]; then
        echo "==> Menambahkan PPA Ondrej PHP ${PHP_TARGET} untuk Ubuntu..."
        apt-get install -y -qq software-properties-common
        add-apt-repository -y ppa:ondrej/php
        apt-get update -qq
    else
        echo "==> Menambahkan repositori Sury PHP ${PHP_TARGET} untuk Debian..."
        mkdir -p /etc/apt/keyrings
        curl -fsSL https://packages.sury.org/php/apt.gpg -o /etc/apt/keyrings/sury-php.gpg
        CODENAME=$(lsb_release -sc)
        echo "deb [signed-by=/etc/apt/keyrings/sury-php.gpg] https://packages.sury.org/php/ ${CODENAME} main" > /etc/apt/sources.list.d/sury-php.list
        apt-get update -qq
    fi
    PHP_PKG_PREFIX="php${PHP_TARGET}"
else
    PHP_PKG_PREFIX="php"
fi

echo "==> Memasang PHP-FPM dan ekstensi yang dibutuhkan (${PHP_PKG_PREFIX})..."
apt-get install -y -qq \
    "${PHP_PKG_PREFIX}-fpm" "${PHP_PKG_PREFIX}-cli" "${PHP_PKG_PREFIX}-mysql" \
    "${PHP_PKG_PREFIX}-mbstring" "${PHP_PKG_PREFIX}-xml" "${PHP_PKG_PREFIX}-curl" \
    "${PHP_PKG_PREFIX}-zip" "${PHP_PKG_PREFIX}-gd" "${PHP_PKG_PREFIX}-intl" \
    "${PHP_PKG_PREFIX}-bcmath"

# OPcache sudah menyatu di core PHP 8.5; pasang paket terpisah hanya jika tersedia
apt-get install -y -qq "${PHP_PKG_PREFIX}-opcache" 2>/dev/null || true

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

echo "==> [3/6] Membuat database ${DB_SVC} & akun ${DB_USER}..."
systemctl enable --now "$DB_SVC"
"$DB_CLI" -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
"$DB_CLI" -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'localhost' IDENTIFIED BY '${DB_PASS}';"
"$DB_CLI" -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';"
"$DB_CLI" -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'localhost';"
"$DB_CLI" -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';"
"$DB_CLI" -e "FLUSH PRIVILEGES;"

echo "==> [4/6] Menyiapkan .env, key aplikasi, storage link, dan migrasi..."
if [[ ! -f "$APP_DIR/.env" ]]; then
    cp "$APP_DIR/.env.vhd.example" "$APP_DIR/.env"
fi

sed -i 's/\r$//' "$APP_DIR/.env"
sed -i "s|^DB_DATABASE=.*|DB_DATABASE=${DB_NAME}|" "$APP_DIR/.env"
sed -i "s|^DB_USERNAME=.*|DB_USERNAME=${DB_USER}|" "$APP_DIR/.env"
sed -i "s|^DB_PASSWORD=.*|DB_PASSWORD=${DB_PASS}|" "$APP_DIR/.env"

# Pastikan VHDX produksi selalu aktif penuh (bukan mode demo) & fitur Backup aktif
BACKUP_FLAG="${BACKUP_ENABLED:-true}"
DEMO_FLAG="${APP_DEMO:-false}"
if grep -qE '^BACKUP_ENABLED=' "$APP_DIR/.env"; then
    sed -i "s|^BACKUP_ENABLED=.*|BACKUP_ENABLED=${BACKUP_FLAG}|" "$APP_DIR/.env"
else
    echo "BACKUP_ENABLED=${BACKUP_FLAG}" >> "$APP_DIR/.env"
fi
if grep -qE '^APP_DEMO=' "$APP_DIR/.env"; then
    sed -i "s|^APP_DEMO=.*|APP_DEMO=${DEMO_FLAG}|" "$APP_DIR/.env"
else
    echo "APP_DEMO=${DEMO_FLAG}" >> "$APP_DIR/.env"
fi
if ! grep -qE '^SYNC_API_TOKEN=' "$APP_DIR/.env"; then
    echo "SYNC_API_TOKEN=" >> "$APP_DIR/.env"
fi
if ! grep -qE '^SYNC_ALLOWED_IPS=' "$APP_DIR/.env"; then
    echo "SYNC_ALLOWED_IPS=" >> "$APP_DIR/.env"
fi
if grep -qE '^LOAD_TEST_ENABLED=' "$APP_DIR/.env"; then
    sed -i "s|^LOAD_TEST_ENABLED=.*|LOAD_TEST_ENABLED=false|" "$APP_DIR/.env"
else
    echo "LOAD_TEST_ENABLED=false" >> "$APP_DIR/.env"
fi

if [[ "$USE_REDIS" == "true" ]]; then
    sed -i "s|^CACHE_STORE=.*|CACHE_STORE=redis|" "$APP_DIR/.env"
    sed -i "s|^SESSION_DRIVER=.*|SESSION_DRIVER=redis|" "$APP_DIR/.env"
    sed -i "s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=sync|" "$APP_DIR/.env"
    sed -i "s|^REDIS_CLIENT=.*|REDIS_CLIENT=phpredis|" "$APP_DIR/.env"
    sed -i "s|^CBT_SHARED_CACHE=.*|CBT_SHARED_CACHE=auto|" "$APP_DIR/.env"
    grep -qE '^CACHE_STORE=' "$APP_DIR/.env" || echo "CACHE_STORE=redis" >> "$APP_DIR/.env"
    grep -qE '^SESSION_DRIVER=' "$APP_DIR/.env" || echo "SESSION_DRIVER=redis" >> "$APP_DIR/.env"
    grep -qE '^REDIS_CLIENT=' "$APP_DIR/.env" || echo "REDIS_CLIENT=phpredis" >> "$APP_DIR/.env"
    grep -qE '^REDIS_HOST=' "$APP_DIR/.env" || echo "REDIS_HOST=127.0.0.1" >> "$APP_DIR/.env"
    grep -qE '^REDIS_PORT=' "$APP_DIR/.env" || echo "REDIS_PORT=6379" >> "$APP_DIR/.env"
    grep -qE '^CBT_SHARED_CACHE=' "$APP_DIR/.env" || echo "CBT_SHARED_CACHE=auto" >> "$APP_DIR/.env"
else
    sed -i "s|^CACHE_STORE=.*|CACHE_STORE=file|" "$APP_DIR/.env"
    sed -i "s|^SESSION_DRIVER=.*|SESSION_DRIVER=file|" "$APP_DIR/.env"
    sed -i "s|^QUEUE_CONNECTION=.*|QUEUE_CONNECTION=sync|" "$APP_DIR/.env"
    sed -i "s|^CBT_SHARED_CACHE=.*|CBT_SHARED_CACHE=false|" "$APP_DIR/.env"
fi

if grep -qE '^APP_KEY=$' "$APP_DIR/.env"; then
    php artisan key:generate --force
fi

mkdir -p "$APP_DIR/storage/app/backups" "$APP_DIR/storage/app/public"
chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod -R 775 "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
chmod 640 "$APP_DIR/.env"
chgrp www-data "$APP_DIR/.env"

sudo -u www-data php artisan config:clear
sudo -u www-data php artisan storage:link --force 2>/dev/null || sudo -u www-data php artisan storage:link || true
sudo -u www-data php artisan migrate --force

if [[ "$SEED_DEMO" == "true" ]]; then
    sudo -u www-data SEED_DEMO=true php artisan db:seed --force
else
    sudo -u www-data php artisan db:seed --class=Smp2WonosariSeeder --force
fi

echo "==> [5/6] Mengonfigurasi Nginx, PHP-FPM, OPcache & Auto-Sync IP saat boot..."
cat > /etc/nginx/sites-available/cbt <<NGINX_CONF
server {
    listen 80 default_server;
    server_name _;
    root ${APP_DIR}/public;
    index index.php;

    charset utf-8;
    client_max_body_size 64M;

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

# Pastikan worker_connections Nginx cukup tinggi (default Debian 768 terlalu kecil untuk 700 siswa serentak!)
if grep -qE '^\s*worker_connections\s+' /etc/nginx/nginx.conf; then
    sed -i -E 's/^\s*worker_connections\s+[0-9]+;/\tworker_connections 4096;/' /etc/nginx/nginx.conf
fi
if ! grep -qE '^\s*worker_rlimit_nofile' /etc/nginx/nginx.conf; then
    sed -i '/^worker_processes/a worker_rlimit_nofile 65535;' /etc/nginx/nginx.conf
fi
if grep -qE '^\s*#\s*multi_accept\s+on;' /etc/nginx/nginx.conf; then
    sed -i -E 's/^\s*#\s*multi_accept\s+on;/\tmulti_accept on;/' /etc/nginx/nginx.conf
fi

# Auto-tuning aman agar tidak OOM / 502 saat 665-700 siswa serentak
TOTAL_RAM_MB=$(awk '/MemTotal/ {printf "%d", $2/1024}' /proc/meminfo)
if [[ "$TOTAL_RAM_MB" -ge 12288 ]]; then
    # Profil 8 vCPU / 16 GB RAM: ~4G MariaDB + ~6G PHP-FPM + 1G Redis + 1.2G OS (sangat lega)
    FPM_MAX_CHILDREN=120
    FPM_START=32
    FPM_MIN_SPARE=24
    FPM_MAX_SPARE=48
    FPM_MAX_REQ=1000
    OPCACHE_MEM=512
    OPCACHE_STR=64
    OPCACHE_JIT="1255"
    OPCACHE_JIT_MEM="128M"
    DB_POOL_SIZE="4G"
    DB_POOL_INSTANCES=4
    DB_MAX_CONN=400
    REDIS_MAXMEM="1024mb"
elif [[ "$TOTAL_RAM_MB" -ge 7168 ]]; then
    # Profil 4-8 vCPU / 8 GB RAM
    FPM_MAX_CHILDREN=80
    FPM_START=20
    FPM_MIN_SPARE=12
    FPM_MAX_SPARE=28
    FPM_MAX_REQ=800
    OPCACHE_MEM=256
    OPCACHE_STR=32
    OPCACHE_JIT="1255"
    OPCACHE_JIT_MEM="64M"
    DB_POOL_SIZE="2G"
    DB_POOL_INSTANCES=2
    DB_MAX_CONN=300
    REDIS_MAXMEM="512mb"
else
    # Profil 4 vCPU / 4 GB RAM: start_servers=16 mencegah antrean fork saat 665 siswa login serentak
    FPM_MAX_CHILDREN=45
    FPM_START=16
    FPM_MIN_SPARE=8
    FPM_MAX_SPARE=20
    FPM_MAX_REQ=500
    OPCACHE_MEM=256
    OPCACHE_STR=32
    OPCACHE_JIT="disable"
    OPCACHE_JIT_MEM="0"
    DB_POOL_SIZE="768M"
    DB_POOL_INSTANCES=1
    DB_MAX_CONN=200
    REDIS_MAXMEM="256mb"
fi

mkdir -p "$DB_CNF_DIR"
cat > "${DB_CNF_DIR}/99-cbt-tuning.cnf" <<DB_CNF
[mysqld]
max_connections = ${DB_MAX_CONN}
thread_cache_size = 100
table_open_cache = 2000
innodb_buffer_pool_size = ${DB_POOL_SIZE}
innodb_buffer_pool_instances = ${DB_POOL_INSTANCES}
innodb_flush_log_at_trx_commit = 2
innodb_io_capacity = 1000
tmp_table_size = 128M
max_heap_table_size = 128M
open_files_limit = 65535
DB_CNF
systemctl restart "$DB_SVC"

cat > "/etc/php/${PHP_VER}/fpm/conf.d/99-cbt-opcache.ini" <<PHP_INI
memory_limit = 256M
upload_max_filesize = 64M
post_max_size = 64M
max_execution_time = 60
opcache.enable = 1
opcache.memory_consumption = ${OPCACHE_MEM}
opcache.interned_strings_buffer = ${OPCACHE_STR}
opcache.max_accelerated_files = 32531
opcache.validate_timestamps = 0
opcache.jit = ${OPCACHE_JIT}
opcache.jit_buffer_size = ${OPCACHE_JIT_MEM}
PHP_INI

cat > "/etc/php/${PHP_VER}/fpm/pool.d/z-cbt-pool.conf" <<POOL_INI
[www]
listen.backlog = 4096
pm = dynamic
pm.max_children = ${FPM_MAX_CHILDREN}
pm.start_servers = ${FPM_START}
pm.min_spare_servers = ${FPM_MIN_SPARE}
pm.max_spare_servers = ${FPM_MAX_SPARE}
pm.max_requests = ${FPM_MAX_REQ}
rlimit_files = 65535
POOL_INI

if [[ "$USE_REDIS" == "true" ]]; then
    mkdir -p /etc/redis/redis.conf.d 2>/dev/null || true
    if [[ -f /etc/redis/redis.conf ]]; then
        grep -q '^# CBT-TUNING' /etc/redis/redis.conf || cat >> /etc/redis/redis.conf <<REDIS_CNF

# CBT-TUNING
maxmemory ${REDIS_MAXMEM}
maxmemory-policy allkeys-lru
save ""
appendonly no
tcp-backlog 2048
REDIS_CNF
    fi
fi

cat > /etc/security/limits.d/99-cbt.conf <<'LIMITS_CONF'
www-data soft nofile 65535
www-data hard nofile 65535
mysql soft nofile 65535
mysql hard nofile 65535
LIMITS_CONF

cat > /etc/sysctl.d/99-cbt-tuning.conf <<'SYSCTL_CONF'
net.core.somaxconn = 4096
net.ipv4.tcp_max_syn_backlog = 4096
net.ipv4.ip_local_port_range = 1024 65535
net.ipv4.tcp_tw_reuse = 1
fs.file-max = 2097152
SYSCTL_CONF
sysctl --system >/dev/null 2>&1 || true

install -m 755 "${APP_DIR}/deploy/debian-vhd/cbt-sync-ip.sh" /usr/local/bin/cbt-sync-ip.sh
install -m 644 "${APP_DIR}/deploy/debian-vhd/cbt-auto-ip.service" /etc/systemd/system/cbt-auto-ip.service
sed -i 's/\r$//' /usr/local/bin/cbt-sync-ip.sh /etc/systemd/system/cbt-auto-ip.service

echo "==> [6/6] Mengaktifkan auto-start saat VHD boot & optimasi Laravel..."
systemctl daemon-reload
if [[ "$USE_REDIS" == "true" ]]; then
    systemctl enable --now redis-server
    systemctl restart redis-server
fi
systemctl enable --now "$PHP_FPM_SERVICE"
systemctl restart "$PHP_FPM_SERVICE"
systemctl enable cbt-auto-ip.service
systemctl start cbt-auto-ip.service || true
sudo -u www-data php artisan optimize
chown -R www-data:www-data "$APP_DIR/storage" "$APP_DIR/bootstrap/cache"
nginx -t
systemctl enable --now nginx
systemctl reload nginx

LAN_IP=$(grep -E '^APP_URL=' "$APP_DIR/.env" | cut -d'=' -f2-)
ACTIVE_CACHE=$(grep -E '^CACHE_STORE=' "$APP_DIR/.env" | cut -d'=' -f2-)
ACTIVE_SESSION=$(grep -E '^SESSION_DRIVER=' "$APP_DIR/.env" | cut -d'=' -f2-)
REDIS_EXT_STATUS=$(php -r 'echo extension_loaded("redis") ? "OK" : "MISSING";')
REDIS_PING_STATUS="NONAKTIF"
if [[ "$USE_REDIS" == "true" ]]; then
    REDIS_PING_STATUS=$(redis-cli ping 2>/dev/null || echo "GAGAL")
fi
FFMPEG_STATUS="TIDAK TERPASANG"
if command -v ffmpeg >/dev/null 2>&1; then
    FFMPEG_STATUS=$(ffmpeg -version 2>/dev/null | head -n1 | awk '{print "OK (" $3 ")"}' || echo "OK")
fi
echo ""
echo "=================================================================="
echo " Espero CBT VHDX (Hyper-V) siap! Otomatis aktif saat VM menyala."
echo " PHP: ${PHP_VER} | ffmpeg: ${FFMPEG_STATUS} | RAM: ${TOTAL_RAM_MB} MB | FPM max_children: ${FPM_MAX_CHILDREN} (start: ${FPM_START})"
echo " DB: ${DB_NAME} (pool: ${DB_POOL_SIZE}, max_conn: ${DB_MAX_CONN})"
echo " Redis: ${USE_REDIS} (ping: ${REDIS_PING_STATUS}, ext phpredis: ${REDIS_EXT_STATUS})"
echo " CACHE_STORE=${ACTIVE_CACHE} | SESSION_DRIVER=${ACTIVE_SESSION}"
echo " Alamat APP_URL saat ini: ${LAN_IP}"
echo ""
echo " Interface Ethernet terdeteksi (untuk setup 2 Ethernet / Dual-NIC):"
ip -4 -o addr show scope global 2>/dev/null | awk '$2 !~ /^(lo|docker|br-|veth|virbr)/ {print "   - " $2 " -> " $4}' || true
echo ""
echo " Jika memakai 2 Ethernet (misal eth0 = LAN Siswa, eth1 = Internet):"
echo "   Atur di ${APP_DIR}/.env:"
echo "     CBT_LAN_INTERFACE=eth0"
echo "     CBT_LOCK_APP_URL=true   # jika IP LAN Siswa sudah statis"
echo "   Lalu jalankan: sudo -u www-data php ${APP_DIR}/artisan config:cache"
echo "=================================================================="

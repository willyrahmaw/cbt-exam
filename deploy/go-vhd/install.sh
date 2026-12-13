#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Installer Binary Tunggal Go + React di Linux Debian VHD (Tanpa Source Code)
# Jalankan sebagai root di Debian VHD: sudo bash /opt/cbt/install.sh
# ==============================================================================

APP_DIR="${APP_DIR:-/opt/cbt}"
DB_NAME="${DB_NAME:-cbtv2}"
DB_USER="${DB_USER:-cbt}"
DB_PASS="${DB_PASS:-cbtpassword}"

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan sebagai root: sudo bash $0"
    exit 1
fi

export DEBIAN_FRONTEND=noninteractive
echo "==> [1/4] Memasang MariaDB, Redis, dan Nginx..."
apt-get update -qq
apt-get install -y -qq mariadb-server redis-server nginx

echo "==> [2/4] Menyiapkan database MariaDB & menerapkan migrasi..."
systemctl enable --now mariadb redis-server
mariadb -e "CREATE DATABASE IF NOT EXISTS \`${DB_NAME}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb -e "CREATE USER IF NOT EXISTS '${DB_USER}'@'127.0.0.1' IDENTIFIED BY '${DB_PASS}';"
mariadb -e "GRANT ALL PRIVILEGES ON \`${DB_NAME}\`.* TO '${DB_USER}'@'127.0.0.1';"
mariadb -e "FLUSH PRIVILEGES;"

for sql_file in "${APP_DIR}"/migrations/*.sql; do
    mariadb "${DB_NAME}" < "$sql_file"
done

echo "==> [3/4] Menyiapkan konfigurasi .env & systemd service cbt-server..."
if [[ ! -f "${APP_DIR}/.env" ]]; then
    cp "${APP_DIR}/.env.example" "${APP_DIR}/.env"
    RAND_SECRET=$(head -c 32 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' | head -c 40)
    sed -i "s|^JWT_SECRET=.*|JWT_SECRET=${RAND_SECRET}|" "${APP_DIR}/.env"
fi

sed -i "s|^APP_PORT=.*|APP_PORT=8080|" "${APP_DIR}/.env"
sed -i "s|^FRONTEND_DIST_DIR=.*|FRONTEND_DIST_DIR=${APP_DIR}/frontend/dist|" "${APP_DIR}/.env"
chmod +x "${APP_DIR}/cbt-server"

cat > /etc/systemd/system/cbt-go.service <<SERVICE
[Unit]
Description=CBT Go Backend + Static React Server
After=network-online.target mariadb.service redis-server.service
Wants=network-online.target

[Service]
Type=simple
WorkingDirectory=${APP_DIR}
ExecStart=${APP_DIR}/cbt-server
Restart=always
RestartSec=3
LimitNOFILE=65536

[Install]
WantedBy=multi-user.target
SERVICE

echo "==> [4/4] Mengaktifkan Nginx reverse proxy (Port 80 -> 8080)..."
cat > /etc/nginx/sites-available/cbt-go <<NGINX
server {
    listen 80 default_server;
    server_name _;
    client_max_body_size 32M;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
        proxy_buffering off;
    }
}
NGINX

rm -f /etc/nginx/sites-enabled/default
ln -sf /etc/nginx/sites-available/cbt-go /etc/nginx/sites-enabled/cbt-go

systemctl daemon-reload
systemctl enable --now cbt-go.service
nginx -t && systemctl enable --now nginx && systemctl reload nginx

echo ""
echo "=================================================================="
echo " CBT Go + React aktif otomatis saat VirtualBox VHD menyala!"
echo " Buka dari browser LAN: http://$(hostname -I | awk '{print $1}')"
echo "=================================================================="

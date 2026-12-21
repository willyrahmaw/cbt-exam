#!/usr/bin/env bash
set -euo pipefail

APP_DIR="${1:-/var/www/cbt}"
ENV_FILE="$APP_DIR/.env"

if [[ ! -f "$ENV_FILE" ]]; then
    exit 0
fi

# Hormati kunci manual jika administrator memakai domain atau IP static tetap
if grep -qE '^CBT_LOCK_APP_URL=true' "$ENV_FILE"; then
    exit 0
fi

# Jika VM memiliki 2 Ethernet (misal eth0 = LAN Siswa, eth1 = Internet), prioritaskan interface yang ditentukan di .env
LAN_IFACE=$(grep -E '^CBT_LAN_INTERFACE=' "$ENV_FILE" | head -n1 | cut -d'=' -f2- | tr -d '"' | tr -d "'" | tr -d '\r' | xargs || true)
LAN_IP=""

if [[ -n "$LAN_IFACE" ]]; then
    LAN_IP=$(ip -4 -o addr show dev "$LAN_IFACE" scope global 2>/dev/null | awk '{split($4,a,"/"); print a[1]; exit}' || true)
fi

# Dual-NIC Hyper-V fallback: jika tidak ada CBT_LAN_INTERFACE, pilih interface global non-default-gateway dulu (LAN Siswa)
if [[ -z "$LAN_IP" ]]; then
    DEFAULT_IFACE=$(ip -4 route show default 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i=="dev"){print $(i+1); exit}}' || true)
    if [[ -n "$DEFAULT_IFACE" ]]; then
        LAN_IP=$(ip -4 -o addr show scope global 2>/dev/null \
            | awk -v def="$DEFAULT_IFACE" '$2 !~ /^(lo|docker|br-|veth|virbr)/ && $2 != def {split($4,a,"/"); print a[1]; exit}' || true)
    fi
fi

# Fallback: ambil IPv4 dari route default; jika offline total, ambil IP LAN pertama
if [[ -z "$LAN_IP" ]]; then
    LAN_IP=$(ip -4 route get 1.1.1.1 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i=="src"){print $(i+1); exit}}' || true)
fi

if [[ -z "$LAN_IP" ]]; then
    LAN_IP=$(ip -4 -o addr show scope global 2>/dev/null \
        | awk '$2 !~ /^(lo|docker|br-|veth|virbr)/ {split($4,a,"/"); print a[1]}' \
        | grep -v '^10\.0\.2\.' \
        | head -n1 || true)
fi

if [[ -z "$LAN_IP" ]]; then
    LAN_IP=$(hostname -I 2>/dev/null | awk '{for(i=1;i<=NF;i++) if($i !~ /^127\./ && $i !~ /^172\.17\./){print $i; exit}}' || true)
fi

if [[ -z "$LAN_IP" ]]; then
    exit 0
fi

NEW_URL="http://${LAN_IP}"
CURRENT_URL=$(grep -E '^APP_URL=' "$ENV_FILE" | head -n1 | cut -d'=' -f2- | tr -d '"' | tr -d "'" | tr -d '\r')

if [[ "$CURRENT_URL" == "$NEW_URL" ]]; then
    exit 0
fi

if grep -qE '^APP_URL=' "$ENV_FILE"; then
    sed -i "s|^APP_URL=.*|APP_URL=${NEW_URL}|" "$ENV_FILE"
else
    echo "APP_URL=${NEW_URL}" >> "$ENV_FILE"
fi

# Segarkan config cache bila APP_URL berubah agar link asset/storage & Livewire sesuai IP baru
if [[ -f "$APP_DIR/artisan" && -f "$APP_DIR/bootstrap/cache/config.php" ]]; then
    sudo -u www-data php "$APP_DIR/artisan" config:cache >/dev/null 2>&1 || true
fi

echo "[cbt-auto-ip] APP_URL diperbarui ke ${NEW_URL}"

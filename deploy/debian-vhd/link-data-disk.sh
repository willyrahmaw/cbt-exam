#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Skrip Menghubungkan Disk 2 (100 GB, misal /data) ke CBTv3
# Memindahkan media soal (gambar/audio) & backup database ke Disk 2 via symlink
# Jalankan sebagai root:
#   sudo bash deploy/debian-vhd/link-data-disk.sh /data /var/www/cbt
# Opsi:
#   ALLOW_NON_MOUNT=true  -> izinkan meski /data belum berupa mountpoint terpisah
# ==============================================================================

DATA_DIR="${1:-/data}"
APP_DIR="${2:-/var/www/cbt}"
ALLOW_NON_MOUNT="${ALLOW_NON_MOUNT:-false}"

if [[ $EUID -ne 0 ]]; then
    echo "Jalankan skrip ini sebagai root (sudo bash $0 [DATA_DIR] [APP_DIR])"
    exit 1
fi

if [[ ! -d "$APP_DIR/storage/app" ]]; then
    echo "ERROR: Direktori aplikasi tidak valid: $APP_DIR/storage/app tidak ditemukan."
    exit 1
fi

if [[ ! -d "$DATA_DIR" ]]; then
    echo "ERROR: Direktori Disk 2 '$DATA_DIR' belum ada."
    echo "Pastikan Disk 2 (100 GB) sudah diformat ext4 dan di-mount ke '$DATA_DIR'."
    exit 1
fi

if command -v mountpoint >/dev/null 2>&1 && ! mountpoint -q "$DATA_DIR"; then
    if [[ "$ALLOW_NON_MOUNT" != "true" ]]; then
        echo "PERINGATAN: '$DATA_DIR' belum terdeteksi sebagai mountpoint disk terpisah."
        echo "Jika memang sengaja memakai folder biasa, jalankan dengan:"
        echo "  sudo ALLOW_NON_MOUNT=true bash $0 $DATA_DIR $APP_DIR"
        exit 1
    fi
fi

link_subdir() {
    local name="$1"
    local src="${APP_DIR}/storage/app/${name}"
    local dst="${DATA_DIR}/cbt/${name}"

    mkdir -p "$dst"

    if [[ -L "$src" ]]; then
        local current_target
        current_target="$(readlink -f "$src" || true)"
        if [[ "$current_target" == "$(readlink -f "$dst")" ]]; then
            echo "==> [SKIP] $src sudah terhubung ke $dst"
            return 0
        fi
        rm -f "$src"
    elif [[ -d "$src" ]]; then
        echo "==> Memindahkan isi $src -> $dst ..."
        cp -a "${src}/." "$dst/"
        rm -rf "$src"
    fi

    ln -s "$dst" "$src"
    echo "==> [OK] Symlink aktif: $src -> $dst"
}

echo "==> Menghubungkan penyimpanan CBTv3 ($APP_DIR) ke Disk 2 ($DATA_DIR)..."
link_subdir "public"
link_subdir "backups"

chown -R www-data:www-data "${DATA_DIR}/cbt"
chmod -R 775 "${DATA_DIR}/cbt"
chown -h www-data:www-data "${APP_DIR}/storage/app/public" "${APP_DIR}/storage/app/backups"

if [[ -f "${APP_DIR}/artisan" ]]; then
    sudo -u www-data php "${APP_DIR}/artisan" storage:link --force 2>/dev/null || \
        sudo -u www-data php "${APP_DIR}/artisan" storage:link || true
fi

echo ""
echo "=================================================================="
echo " Disk 2 berhasil dihubungkan ke CBTv3!"
echo "   Media soal (gambar/audio): ${APP_DIR}/storage/app/public -> ${DATA_DIR}/cbt/public"
echo "   Backup database          : ${APP_DIR}/storage/app/backups -> ${DATA_DIR}/cbt/backups"
echo ""
df -h "$DATA_DIR"
echo "=================================================================="

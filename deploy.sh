#!/usr/bin/env bash
# Deploy script untuk portal desa (Laravel 13 + Vue 3 + Inertia + Vite)
# Penggunaan:
#   ./deploy.sh                  # Deploy standar (git pull, composer, npm build, migrate, cache)
#   ./deploy.sh --no-git         # Lewati git pull (mis. upload arsip manual / SCP / cPanel)
#   ./deploy.sh --no-composer    # Lewati composer install (jika folder vendor/ sudah diunggah)
#   ./deploy.sh --no-build       # Lewati npm ci & npm run build (jika aset public/build sudah ada)
#   ./deploy.sh --seed           # Jalankan db:seed setelah migrate (gunakan hanya saat instalasi awal)
#   ./deploy.sh --no-down        # Tanpa mode maintenance
#
# Variabel opsional:
#   DEPLOY_BRANCH=main PHP_BIN=php COMPOSER_BIN=composer NPM_BIN=npm PHP_FPM_SERVICE=php8.3-fpm ./deploy.sh

set -Eeuo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$APP_DIR"

BRANCH="${DEPLOY_BRANCH:-main}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-}"

SKIP_GIT=0
SKIP_COMPOSER=0
SKIP_BUILD=0
RUN_SEED=0
USE_MAINTENANCE=1
IN_MAINTENANCE=0

for arg in "$@"; do
    case "$arg" in
        --no-git)      SKIP_GIT=1 ;;
        --no-composer) SKIP_COMPOSER=1 ;;
        --no-build)    SKIP_BUILD=1 ;;
        --seed)        RUN_SEED=1 ;;
        --no-down)     USE_MAINTENANCE=0 ;;
        -h|--help)
            sed -n '2,13p' "$0"
            exit 0
            ;;
        *)
            echo "[ERROR] Opsi tidak dikenal: $arg (gunakan --help)" >&2
            exit 1
            ;;
    esac
done

log() {
    printf '\n[%s] %s\n' "$(date '+%Y-%m-%d %H:%M:%S')" "$1"
}

cleanup() {
    local exit_code=$?
    if [[ "$IN_MAINTENANCE" -eq 1 ]]; then
        echo ""
        echo "[INFO] Mengembalikan aplikasi dari mode maintenance..."
        "$PHP_BIN" artisan up --no-interaction || true
    fi
    if [[ "$exit_code" -ne 0 ]]; then
        echo "[ERROR] Deploy gagal dengan kode keluar $exit_code." >&2
    fi
    exit "$exit_code"
}
trap cleanup EXIT

require_cmd() {
    if ! command -v "$1" >/dev/null 2>&1; then
        echo "[ERROR] Perintah '$1' tidak ditemukan di PATH server." >&2
        exit 1
    fi
}

COMPOSER_CMD=()

resolve_composer() {
    if command -v "$COMPOSER_BIN" >/dev/null 2>&1; then
        COMPOSER_CMD=("$COMPOSER_BIN")
        return 0
    fi

    for candidate in \
        "/opt/cpanel/composer/bin/composer" \
        "/usr/local/bin/composer" \
        "$HOME/bin/composer" \
        "$HOME/.local/bin/composer"; do
        if [[ -x "$candidate" ]]; then
            COMPOSER_CMD=("$candidate")
            return 0
        fi
    done

    for phar in "$APP_DIR/composer.phar" "$HOME/composer.phar" "/usr/local/bin/composer.phar"; do
        if [[ -f "$phar" ]]; then
            COMPOSER_CMD=("$PHP_BIN" "$phar")
            return 0
        fi
    done

    return 1
}

log "1/8 Memeriksa prasyarat server"
if [[ ! -f ".env" ]]; then
    echo "[ERROR] File .env tidak ditemukan di $APP_DIR. Salin .env.example lalu sesuaikan kredensial." >&2
    exit 1
fi
require_cmd "$PHP_BIN"
if [[ "$SKIP_COMPOSER" -eq 0 ]]; then
    if ! resolve_composer; then
        echo "[ERROR] Perintah 'composer' tidak ditemukan di server (termasuk lokasi umum cPanel)." >&2
        echo "[INFO] Gunakan 'bash deploy.sh --no-composer' jika folder vendor/ sudah ada, atau isi COMPOSER_BIN=/path/ke/composer." >&2
        exit 1
    fi
fi
if [[ "$SKIP_BUILD" -eq 0 ]]; then
    if ! command -v "$NPM_BIN" >/dev/null 2>&1; then
        echo "[ERROR] Perintah '$NPM_BIN' tidak ditemukan di PATH server." >&2
        echo "[INFO] Gunakan 'bash deploy.sh --no-build' jika folder public/build/ sudah diunggah dari lokal." >&2
        exit 1
    fi
fi
if [[ "$SKIP_GIT" -eq 0 && -d ".git" ]]; then
    require_cmd git
fi

if grep -qE '^APP_DEBUG=true' .env; then
    echo "[PERINGATAN] APP_DEBUG=true masih aktif di .env. Ubah ke APP_DEBUG=false di server produksi."
fi
if grep -qE '^APP_ENV=local' .env; then
    echo "[PERINGATAN] APP_ENV=local masih aktif di .env. Ubah ke APP_ENV=production di server produksi."
fi

log "2/8 Memastikan struktur direktori storage dan cache"
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

if [[ "$USE_MAINTENANCE" -eq 1 ]]; then
    log "3/8 Mengaktifkan mode maintenance"
    "$PHP_BIN" artisan down --retry=60 --no-interaction
    IN_MAINTENANCE=1
else
    log "3/8 Melewati mode maintenance (--no-down)"
fi

if [[ "$SKIP_GIT" -eq 0 && -d ".git" ]]; then
    log "4/8 Menarik pembaruan dari branch '$BRANCH'"
    git fetch --prune origin "$BRANCH"
    git pull --ff-only origin "$BRANCH"
else
    log "4/8 Melewati git pull"
fi

if [[ "$SKIP_COMPOSER" -eq 0 ]]; then
    log "5/8 Memasang dependensi PHP (${COMPOSER_CMD[*]})"
    "${COMPOSER_CMD[@]}" install \
        --no-dev \
        --no-interaction \
        --prefer-dist \
        --optimize-autoloader
else
    log "5/8 Melewati composer install (--no-composer)"
fi

if [[ "$SKIP_BUILD" -eq 0 ]]; then
    log "6/8 Membangun aset frontend (Vite)"
    if [[ -f "package-lock.json" ]]; then
        "$NPM_BIN" ci --no-audit --no-fund
    else
        "$NPM_BIN" install --no-audit --no-fund
    fi
    "$NPM_BIN" run build
else
    log "6/8 Melewati build frontend (--no-build)"
fi

# Pastikan file hot dev-server tidak tertinggal di produksi
rm -f public/hot

log "7/8 Menjalankan migrasi database dan symlink storage"
"$PHP_BIN" artisan migrate --force --no-interaction

if [[ "$RUN_SEED" -eq 1 ]]; then
    echo "[INFO] Menjalankan seeder (--seed)..."
    "$PHP_BIN" artisan db:seed --force --no-interaction
fi

if [[ ! -L "public/storage" && ! -d "public/storage" ]]; then
    "$PHP_BIN" artisan storage:link --no-interaction
fi

log "8/8 Membangun ulang cache aplikasi dan memuat ulang worker"
"$PHP_BIN" artisan optimize:clear --no-interaction
"$PHP_BIN" artisan config:cache --no-interaction
"$PHP_BIN" artisan route:cache --no-interaction
"$PHP_BIN" artisan view:cache --no-interaction
"$PHP_BIN" artisan event:cache --no-interaction
"$PHP_BIN" artisan permission:cache-reset --no-interaction || true
"$PHP_BIN" artisan queue:restart --no-interaction || true

if [[ -n "$PHP_FPM_SERVICE" ]] && command -v systemctl >/dev/null 2>&1; then
    echo "[INFO] Memuat ulang layanan $PHP_FPM_SERVICE..."
    systemctl reload "$PHP_FPM_SERVICE" || echo "[PERINGATAN] Gagal reload $PHP_FPM_SERVICE (cek izin sudo)."
fi

if [[ "$IN_MAINTENANCE" -eq 1 ]]; then
    "$PHP_BIN" artisan up --no-interaction
    IN_MAINTENANCE=0
fi

log "Deploy selesai dengan sukses."

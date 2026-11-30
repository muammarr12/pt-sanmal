#!/usr/bin/env bash
#
# Build a deterministic, self-contained release ZIP for cPanel deployment.
#
#   bash scripts/build-release.sh <output-zip-path>
#
# The archive contains:
#   sanmal/       → Laravel application root (source, production vendor, public assets)
#                   sanmal/public/ is the cPanel document root (entry point + .htaccess)
#
set -euo pipefail

APP_DIR_NAME="sanmal"

log() {
    printf '[build-release] %s\n' "$1"
}

fail() {
    printf '[build-release] ERROR: %s\n' "$1" >&2
    exit 1
}

usage() {
    printf 'Usage: bash scripts/build-release.sh <output-zip-path>\n' >&2
    exit 1
}

[ "$#" -eq 1 ] || usage

OUTPUT_PATH="$1"
[ -n "$OUTPUT_PATH" ] || usage

REPO_ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$REPO_ROOT"

# Path output harus absolut sebelum proses berpindah ke direktori staging.
mkdir -p "$(dirname "$OUTPUT_PATH")"
OUTPUT_PATH="$(cd "$(dirname "$OUTPUT_PATH")" && pwd)/$(basename "$OUTPUT_PATH")"

[ -f composer.json ] || fail "composer.json tidak ditemukan."
[ -f composer.lock ] || fail "composer.lock tidak ditemukan."
[ -f package.json ] || fail "package.json tidak ditemukan."
[ -d node_modules ] || fail "node_modules belum terpasang (jalankan npm install terlebih dahulu)."

if [ -n "$(git status --porcelain --untracked-files=no 2>/dev/null || true)" ]; then
    fail "Working tree memiliki perubahan pada berkas terlacak; release harus dibangun dari checkout bersih."
fi

SOURCE_COMMIT="$(git rev-parse HEAD 2>/dev/null || echo unknown)"

log "Membersihkan cache konfigurasi agar aset dibangun dari sumber terkini."
php artisan config:clear >/dev/null 2>&1 || true

# Hasilkan APP_KEY secara lokal agar .env dalam ZIP sudah memiliki kunci sebenarnya.
log "Menghasilkan kunci aplikasi (APP_KEY) secara lokal."
if [ ! -f .env ]; then
    cp .env.example .env
fi
php artisan key:generate --force --no-interaction --ansi >/dev/null 2>&1 || true

rm -f public/hot

log "Membangun aset frontend (npm run build)."
npm run build

# Buat symlink storage secara lokal agar public/storage ada di ZIP.
log "Membuat symlink storage (public/storage -> storage/app/public) secara lokal."
php artisan storage:link --force >/dev/null 2>&1 || true

STAGING_DIR="$(mktemp -d "${TMPDIR:-/tmp}/sanmal-release-XXXXXX")"
cleanup() {
    rm -rf "$STAGING_DIR"
}
trap cleanup EXIT

APP_STAGE="$STAGING_DIR/$APP_DIR_NAME"
mkdir -p "$APP_STAGE"

log "Menyalin sumber aplikasi (hanya berkas terlacak; tanpa tests, docs, dan e2e)."

# Hanya berkas yang terlacak Git yang disalin agar arsip deterministik dan
# bebas berkas sider yang tidak pernah masuk ke rilis.
git ls-files -z -- \
    ':!tests' \
    ':!e2e' \
    ':!docs' \
    ':!.github' \
    ':!.hermes' \
    ':!.codegraph' \
    ':!.impeccable' \
    ':!mockups' \
    ':!install-arch.sh' \
    ':!architecture-review-report.html' \
    ':!storage/framework/cache' \
    ':!storage/framework/testing' \
    ':!storage/framework/views' \
    ':!storage/framework/sessions' \
    ':!storage/app/private' \
    ':!storage/app/public' \
    ':!storage/logs' \
    | tar --null -T - -cf - | tar -xf - -C "$APP_STAGE"

# Siapkan berkas .env untuk deployment cPanel.
# APP_KEY sudah di-generate secara lokal dan dikabarkan ke ZIP.
# Kunci rahasia lain (DB_*, MAIL_PASSWORD, SUPERADMIN_PASSWORD, API key eksternal)
# dikosongkan dan diisi manual di server setelah mengextract ZIP.
if [ -f .env ]; then
    cp .env "$APP_STAGE/.env"
elif [ -f "$APP_STAGE/.env.example" ]; then
    cp "$APP_STAGE/.env.example" "$APP_STAGE/.env"
fi

if [ -f "$APP_STAGE/.env" ]; then
    sed -i 's/^APP_DEBUG=.*/APP_DEBUG=false/' "$APP_STAGE/.env"
    sed -i 's#^APP_URL=.*#APP_URL=https://sanmal.leonsmith.online#' "$APP_STAGE/.env"
    sed -i 's/^DB_DATABASE=.*/DB_DATABASE=/' "$APP_STAGE/.env"
    sed -i 's/^DB_USERNAME=.*/DB_USERNAME=/' "$APP_STAGE/.env"
    sed -i 's/^DB_PASSWORD=.*/DB_PASSWORD=/' "$APP_STAGE/.env"
    sed -i 's/^MAIL_PASSWORD=.*/MAIL_PASSWORD=/' "$APP_STAGE/.env"
    sed -i 's/^SUPERADMIN_PASSWORD=.*/SUPERADMIN_PASSWORD=/' "$APP_STAGE/.env"
    sed -i 's/^GEOAPIFY_API_KEY=.*/GEOAPIFY_API_KEY=/' "$APP_STAGE/.env"
    sed -i 's/^GOOGLE_DRIVE_CLIENT_ID=.*/GOOGLE_DRIVE_CLIENT_ID=/' "$APP_STAGE/.env"
    sed -i 's/^GOOGLE_DRIVE_CLIENT_SECRET=.*/GOOGLE_DRIVE_CLIENT_SECRET=/' "$APP_STAGE/.env"
    sed -i 's/^GOOGLE_DRIVE_REFRESH_TOKEN=.*/GOOGLE_DRIVE_REFRESH_TOKEN=/' "$APP_STAGE/.env"
    sed -i 's/^GOOGLE_DRIVE_ATTENDANCE_FOLDER_ID=.*/GOOGLE_DRIVE_ATTENDANCE_FOLDER_ID=/' "$APP_STAGE/.env"
fi

# Pastikan symlink public/storage ada di staging (untuk cPanel extract).
ln -sf ../storage/app/public "$APP_STAGE/public/storage" 2>/dev/null || true

# Aset hasil build tidak terlacak Git, jadi disalin terpisah.
if [ -d public/build ]; then
    mkdir -p "$APP_STAGE/public/build"
    tar -cf - -C public build | tar -xf - -C "$APP_STAGE/public"
fi

# Pastikan struktur direktori writable tersedia di arsip.
mkdir -p \
    "$APP_STAGE/storage/app/private" \
    "$APP_STAGE/storage/app/public" \
    "$APP_STAGE/storage/framework/cache/data" \
    "$APP_STAGE/storage/framework/sessions" \
    "$APP_STAGE/storage/framework/views" \
    "$APP_STAGE/storage/logs" \
    "$APP_STAGE/bootstrap/cache"

for writable in \
    "storage/app/private" \
    "storage/app/public" \
    "storage/framework/cache/data" \
    "storage/framework/sessions" \
    "storage/framework/views" \
    "storage/logs" \
    "bootstrap/cache"; do
    printf '*\n!.gitignore\n' > "$APP_STAGE/$writable/.gitignore"
done

rm -rf "$APP_STAGE/storage/logs"/*.log 2>/dev/null || true

log "Memasang dependensi produksi (composer install --no-dev) di direktori staging."
(
    cd "$APP_STAGE"
    composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts --quiet
    composer dump-autoload --optimize --no-interaction --quiet
)

log "Menyiapkan .htaccess untuk document root Laravel (public/)."

cat > "$APP_STAGE/public/.htaccess" <<'HTA'
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Handle Authorization Header
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Redirect Trailing Slashes If Not A Folder
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_URI} (.+)/$
    RewriteRule ^ %1 [L,R=301]

    # Send Requests To Front Controller
    RewriteCond %{REQUEST_FILENAME} !-d
    RewriteCond %{REQUEST_FILENAME} !-f
    RewriteRule ^ index.php [L]
</IfModule>

<IfModule !mod_rewrite.c>
    DirectoryIndex index.php
</IfModule>
HTA
log "Membangun arsip ZIP."

rm -f "$OUTPUT_PATH"

(
    cd "$STAGING_DIR"
    zip -qr "$OUTPUT_PATH" "$APP_DIR_NAME"
)

ARCHIVE_SIZE="$(du -h "$OUTPUT_PATH" | cut -f1)"
CHECKSUM="$(sha256sum "$OUTPUT_PATH" | cut -d' ' -f1)"

log "Arsip siap: $OUTPUT_PATH"
log "Ukuran: $ARCHIVE_SIZE"
log "SHA256: $CHECKSUM"
log "Source commit: $SOURCE_COMMIT"

printf '%s\n' "$SOURCE_COMMIT" > "${OUTPUT_PATH%.zip}.commit"
printf '%s\n' "$CHECKSUM" > "${OUTPUT_PATH%.zip}.sha256"

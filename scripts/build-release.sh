#!/usr/bin/env bash
#
# Build a deterministic, self-contained release ZIP for cPanel deployment.
#
#   bash scripts/build-release.sh <output-zip-path>
#
# Optional env override:
#   RELEASE_APP_URL=https://sanmal.leonsmith.online
#
# The archive contains:
#   sanmal/       -> Extract inside /home/<user>/apps/ so cPanel Document Root
#                    points directly to /home/<user>/apps/sanmal/public
#
set -euo pipefail

APP_DIR_NAME="sanmal"
RELEASE_APP_URL="${RELEASE_APP_URL:-https://sanmal.leonsmith.online}"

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
command -v zip >/dev/null 2>&1 || fail "Perintah 'zip' tidak ditemukan."
command -v composer >/dev/null 2>&1 || fail "Perintah 'composer' tidak ditemukan."
command -v php >/dev/null 2>&1 || fail "Perintah 'php' tidak ditemukan."

if [ -n "$(git status --porcelain --untracked-files=no 2>/dev/null || true)" ]; then
    fail "Working tree memiliki perubahan pada berkas terlacak; release harus dibangun dari checkout bersih."
fi

SOURCE_COMMIT="$(git rev-parse HEAD 2>/dev/null || echo unknown)"

log "Membangun aset frontend produksi."
if [ -x ./node_modules/.bin/vp ]; then
    ./node_modules/.bin/vp build
else
    npm run build
fi

[ -f public/build/manifest.json ] || fail "public/build/manifest.json tidak ditemukan setelah build frontend."

STAGING_DIR="$(mktemp -d "${TMPDIR:-/tmp}/sanmal-release-XXXXXX")"
cleanup() {
    rm -rf "$STAGING_DIR"
}
trap cleanup EXIT

APP_STAGE="$STAGING_DIR/$APP_DIR_NAME"
mkdir -p "$APP_STAGE"

log "Menyalin sumber aplikasi (hanya berkas terlacak; tanpa tests, docs, e2e, dan tooling dev)."

# Hanya berkas yang terlacak Git yang disalin agar arsip deterministik dan
# bebas berkas dev/lokal yang tidak pernah masuk ke rilis.
git ls-files -z -- \
    ':!tests' \
    ':!e2e' \
    ':!docs' \
    ':!.github' \
    ':!.hermes' \
    ':!.codegraph' \
    ':!.impeccable' \
    ':!.agents' \
    ':!AGENTS.md' \
    ':!mockups' \
    ':!scripts' \
    ':!install-arch.sh' \
    ':!phpstan.neon' \
    ':!phpstan-baseline.neon' \
    ':!phpunit.xml' \
    ':!playwright.config.*' \
    ':!storage/framework/cache' \
    ':!storage/framework/testing' \
    ':!storage/framework/views' \
    ':!storage/framework/sessions' \
    ':!storage/app/private' \
    ':!storage/app/public' \
    ':!storage/logs' \
    | tar --null -T - -cf - | tar -xf - -C "$APP_STAGE"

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

# Siapkan berkas .env produksi yang bersih dari .env.example (tanpa menyentuh .env lokal).
log "Menyiapkan template .env produksi dengan APP_KEY baru."
[ -f "$APP_STAGE/.env.example" ] || fail ".env.example tidak ditemukan."
cp "$APP_STAGE/.env.example" "$APP_STAGE/.env"

GENERATED_KEY="$(php -r 'echo "base64:".base64_encode(random_bytes(32));')"

sed -i 's|^APP_NAME=.*|APP_NAME="SanMal Calibration Laboratory"|' "$APP_STAGE/.env"
sed -i "s|^APP_ENV=.*|APP_ENV=production|" "$APP_STAGE/.env"
sed -i "s|^APP_KEY=.*|APP_KEY=${GENERATED_KEY}|" "$APP_STAGE/.env"
sed -i "s|^APP_DEBUG=.*|APP_DEBUG=false|" "$APP_STAGE/.env"
sed -i "s|^APP_URL=.*|APP_URL=${RELEASE_APP_URL}|" "$APP_STAGE/.env"
sed -i "s|^APP_LOCALE=.*|APP_LOCALE=id|" "$APP_STAGE/.env"
sed -i "s|^APP_FALLBACK_LOCALE=.*|APP_FALLBACK_LOCALE=id|" "$APP_STAGE/.env"
sed -i "s|^LOG_LEVEL=.*|LOG_LEVEL=warning|" "$APP_STAGE/.env"
sed -i "s|^SESSION_SECURE_COOKIE=.*|SESSION_SECURE_COOKIE=true|" "$APP_STAGE/.env"
sed -i "s|^BROADCAST_CONNECTION=.*|BROADCAST_CONNECTION=null|" "$APP_STAGE/.env"
sed -i "s|^MAIL_MAILER=.*|MAIL_MAILER=smtp|" "$APP_STAGE/.env"

# Pastikan file hot dev tidak ikut masuk & salin hasil build produksi.
rm -f "$APP_STAGE/public/hot" "$APP_STAGE/public/fonts-manifest.dev.json"
mkdir -p "$APP_STAGE/public/build"
tar -cf - -C public build | tar -xf - -C "$APP_STAGE/public"

# Buat symlink relatif public/storage -> ../storage/app/public untuk cPanel.
rm -rf "$APP_STAGE/public/storage"
ln -s ../storage/app/public "$APP_STAGE/public/storage"

log "Memasang dependensi produksi (composer install --no-dev) dan package discovery di staging."
(
    cd "$APP_STAGE"
    composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --no-scripts --quiet
    composer dump-autoload --optimize --no-interaction --quiet
    php artisan package:discover --ansi --no-interaction >/dev/null
)

log "Membangun arsip ZIP (mempertahankan symlink)."
rm -f "$OUTPUT_PATH"

(
    cd "$STAGING_DIR"
    zip -qry "$OUTPUT_PATH" "$APP_DIR_NAME"
)

ARCHIVE_SIZE="$(du -h "$OUTPUT_PATH" | cut -f1)"
CHECKSUM="$(sha256sum "$OUTPUT_PATH" | cut -d' ' -f1)"

log "Arsip siap: $OUTPUT_PATH"
log "Ukuran: $ARCHIVE_SIZE"
log "SHA256: $CHECKSUM"
log "Source commit: $SOURCE_COMMIT"
log "Petunjuk cPanel: ekstrak ZIP di /home/<user>/apps/ (sehingga docroot = /apps/sanmal/public), lalu isi DB/SMTP/SUPERADMIN di .env dan jalankan migrate + db:seed + bootstrap-superadmin + storage:link + optimize."

printf '%s\n' "$SOURCE_COMMIT" > "${OUTPUT_PATH%.zip}.commit"
printf '%s\n' "$CHECKSUM" > "${OUTPUT_PATH%.zip}.sha256"

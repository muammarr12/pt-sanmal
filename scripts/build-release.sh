#!/usr/bin/env bash
#
# Build a deterministic, self-contained release ZIP for cPanel deployment.
#
#   bash scripts/build-release.sh <output-zip-path>
#
# The archive contains:
#   sanmal/       → Laravel application root (source, production vendor, public assets)
#   public_html/  → cPanel document root (entry point adapter + .htaccess only)
#
set -euo pipefail

APP_DIR_NAME="sanmal"
DOCROOT_DIR_NAME="public_html"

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

<<<<<<< HEAD
if [ -n "$(git status --porcelain 2>/dev/null || true)" ]; then
    fail "Working tree memiliki perubahan tracked/untracked; release harus dibangun dari checkout bersih."
=======
if [ -n "$(git status --porcelain --untracked-files=no 2>/dev/null || true)" ]; then
    fail "Working tree memiliki perubahan pada berkas terlacak; release harus dibangun dari checkout bersih."
>>>>>>> feature/ui-foundation-standardization
fi

SOURCE_COMMIT="$(git rev-parse HEAD 2>/dev/null || echo unknown)"

log "Membersihkan cache konfigurasi agar aset dibangun dari sumber terkini."
php artisan config:clear >/dev/null 2>&1 || true
rm -f public/hot

log "Membangun aset frontend (npm run build)."
npm run build

STAGING_DIR="$(mktemp -d "${TMPDIR:-/tmp}/sanmal-release-XXXXXX")"
cleanup() {
    rm -rf "$STAGING_DIR"
}
trap cleanup EXIT

APP_STAGE="$STAGING_DIR/$APP_DIR_NAME"
DOCROOT_STAGE="$STAGING_DIR/$DOCROOT_DIR_NAME"
mkdir -p "$APP_STAGE" "$DOCROOT_STAGE"

<<<<<<< HEAD
log "Menyalin sumber aplikasi (tanpa .env, node_modules, tests, dan storage berisi)."

tar -cf - \
    --exclude='./.env' \
    --exclude='./.env.*' \
    --exclude='./node_modules' \
    --exclude='./tests' \
    --exclude='./.git' \
    --exclude='./.github' \
    --exclude='./storage/app/private/*' \
    --exclude='./storage/app/public/*' \
    --exclude='./storage/framework/cache/data/*' \
    --exclude='./storage/framework/sessions/*' \
    --exclude='./storage/framework/views/*' \
    --exclude='./storage/logs/*' \
    --exclude='./bootstrap/cache/*.php' \
    --exclude='./public/hot' \
    --exclude='./public/storage' \
    --exclude='./e2e' \
    --exclude='./docs' \
    --exclude='./.phpunit.result.cache' \
    --exclude='./test-results' \
    --exclude='./.codegraph' \
    --exclude='./.agents' \
    --exclude='./.superpowers' \
    --exclude='./storage/framework/cache/*' \
    --exclude='./storage/framework/testing/*' \
    --exclude='./storage/framework/views/*' \
    --exclude='./storage/framework/sessions/*' \
    --exclude='./database/*.sqlite' \
    --exclude='./database/*.sqlite-journal' \
    . | tar -xf - -C "$APP_STAGE"
=======
log "Menyalin sumber aplikasi (hanya berkas terlacak; tanpa tests, docs, dan e2e)."

# Hanya berkas yang terlacak Git yang disalin agar arsip deterministik dan
# bebas berkas sider yang tidak pernah masuk ke rilis.
git ls-files -z -- \
    ':!tests' \
    ':!e2e' \
    ':!docs' \
    ':!.github' \
    ':!.env.example' \
    ':!storage/framework/cache' \
    ':!storage/framework/testing' \
    ':!storage/framework/views' \
    ':!storage/framework/sessions' \
    ':!storage/app/private' \
    ':!storage/app/public' \
    ':!storage/logs' \
    | tar --null -T - -cf - | tar -xf - -C "$APP_STAGE"

# Aset hasil build tidak terlacak Git, jadi disalin terpisah.
if [ -d public/build ]; then
    mkdir -p "$APP_STAGE/public/build"
    tar -cf - -C public build | tar -xf - -C "$APP_STAGE/public"
fi
>>>>>>> feature/ui-foundation-standardization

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
)

log "Menyiapkan document root cPanel (${DOCROOT_DIR_NAME}) dengan adapter dan .htaccess."

cat > "$DOCROOT_STAGE/index.php" <<'PHP'
<?php

/*
 * Adapter document root cPanel ke folder aplikasi Laravel di luar public_html.
 * Path relatif ini harus disesuaikan dengan nama folder aplikasi di server.
 *
 * LARAVEL_START didefinisikan oleh public/index.php milik Laravel, jadi adapter
 * tidak boleh mendefinisikanya lagi (PHP 9 akan memperlakukannya sebagai error).
 */

require __DIR__.'/../sanmal/public/index.php';
PHP

cat > "$DOCROOT_STAGE/.htaccess" <<'HTA'
<IfModule mod_rewrite.c>
    <IfModule mod_negotiation.c>
        Options -MultiViews -Indexes
    </IfModule>

    RewriteEngine On

    # Teruskan header Authorization (mis. saat memakai token API).
    RewriteCond %{HTTP:Authorization} .
    RewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]

    # Berkas statis & berkas publik dilayani dari folder public/ milik aplikasi.
    RewriteCond %{DOCUMENT_ROOT}/../sanmal/public/$1 -f
    RewriteRule ^(.+)$ ../sanmal/public/$1 [L]

    # Sisanya ditangani front controller Laravel.
    RewriteRule ^ index.php [L]
</IfModule>

<IfModule !mod_rewrite.c>
    DirectoryIndex index.php
</IfModule>
HTA

# .htaccess aplikasi ikut tersalin di dalam public/ (milik Laravel) tanpa perubahan.
log "Membangun arsip ZIP."

rm -f "$OUTPUT_PATH"

(
    cd "$STAGING_DIR"
    zip -qr "$OUTPUT_PATH" "$APP_DIR_NAME" "$DOCROOT_DIR_NAME"
)

ARCHIVE_SIZE="$(du -h "$OUTPUT_PATH" | cut -f1)"
CHECKSUM="$(sha256sum "$OUTPUT_PATH" | cut -d' ' -f1)"

log "Arsip siap: $OUTPUT_PATH"
log "Ukuran: $ARCHIVE_SIZE"
log "SHA256: $CHECKSUM"
log "Source commit: $SOURCE_COMMIT"

printf '%s\n' "$SOURCE_COMMIT" > "${OUTPUT_PATH%.zip}.commit"
printf '%s\n' "$CHECKSUM" > "${OUTPUT_PATH%.zip}.sha256"

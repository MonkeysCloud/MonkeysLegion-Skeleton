#!/bin/bash
set -e

# ═══════════════════════════════════════════════════════════════════════════════
# MonkeysLegion v2 — PHP Container Entrypoint
# ═══════════════════════════════════════════════════════════════════════════════

WORKDIR="/var/www/html"

echo "🚀 MonkeysLegion PHP container starting..."

# ── Ensure runtime directories exist and are writable ─────────────────────────
mkdir -p \
    "$WORKDIR/var/cache" \
    "$WORKDIR/var/cache/views" \
    "$WORKDIR/var/cache/phpstan" \
    "$WORKDIR/var/log" \
    "$WORKDIR/var/sessions" \
    "$WORKDIR/var/migrations" \
    "$WORKDIR/storage/cache" \
    "$WORKDIR/storage/logs" \
    "$WORKDIR/public/build"

# Fix ownership for PHP-FPM worker (www-data) — needed for bind mounts
chown -R www-data:www-data \
    "$WORKDIR/var" \
    "$WORKDIR/storage" \
    "$WORKDIR/public/build"
chmod -R 775 \
    "$WORKDIR/var" \
    "$WORKDIR/storage" \
    "$WORKDIR/public/build"

# ── Install Composer dependencies if missing ─────────────────────────────────
if [ ! -d "$WORKDIR/vendor" ] || [ ! -f "$WORKDIR/vendor/autoload.php" ]; then
    echo "📦 Installing Composer dependencies..."
    cd "$WORKDIR"
    composer install --no-interaction --prefer-dist --optimize-autoloader
else
    echo "✅ Composer dependencies already present."
fi

php "$WORKDIR/bin/bootstrap-env.php"

echo "✅ Setup complete. Handing off to: $@"
exec "$@"

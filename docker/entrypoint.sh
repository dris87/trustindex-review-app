#!/bin/sh
set -e

###############################################################################
# Container start-up: bring the application to a runnable state, then hand off
# to the CMD (the PHP web server).
#
# This runs on *every* container start, not at build time, because the SQLite
# database lives on a mounted volume — it may be empty on first boot and must
# be created and migrated here rather than baked into the image.
###############################################################################

cd /app

# In case the source is bind-mounted and dependencies are missing (dev), make
# sure the vendor directory exists before touching the console.
if [ ! -f vendor/autoload_runtime.php ]; then
    echo "[entrypoint] Composer dependencies missing — installing..."
    composer install --no-interaction --prefer-dist --no-progress
fi

# Make sure var/ is writable (bind-mounts can reset ownership).
mkdir -p var
chmod -R ug+rw var || true

echo "[entrypoint] Preparing database..."
# Create the SQLite file if it does not exist yet. On SQLite the --if-not-exists
# probe calls an unsupported "list databases" operation, so we ignore its exit
# status; the migration step below creates the schema regardless.
php bin/console doctrine:database:create --if-not-exists --no-interaction 2>/dev/null || true

# Apply migrations. On a fresh DB this builds the schema; on an existing one it
# is a no-op. --allow-no-migration keeps start-up green before the first migration.
php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# Seed demo data only when the table is empty, so restarts don't duplicate rows.
REVIEW_COUNT=$(php bin/console dbal:run-sql "SELECT COUNT(*) AS c FROM review" --no-interaction 2>/dev/null | grep -oE '[0-9]+' | head -n1 || echo "0")
if [ "${REVIEW_COUNT:-0}" = "0" ]; then
    echo "[entrypoint] Empty database — loading demo fixtures..."
    php bin/console doctrine:fixtures:load --no-interaction || true
else
    echo "[entrypoint] Database already has ${REVIEW_COUNT} reviews — skipping fixtures."
fi

# Compile the SASS stylesheet so the pages have their CSS on first request.
php bin/console sass:build || true

# Warm the cache for the active environment so the first request is fast.
php bin/console cache:clear --no-interaction || true

echo "[entrypoint] Ready. Starting web server on :8000"
exec "$@"

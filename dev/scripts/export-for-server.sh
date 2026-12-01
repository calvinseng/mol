#!/usr/bin/env bash
# One-time data move: exports the local database (URLs rewritten for staging) and uploads
# into dev/dist/. If SSH_TARGET is set, also copies them and server-import.sh to ~/mol-import/.
set -euo pipefail
. "$(dirname "$0")/_env.sh"
cd "$DEV_DIR" && mkdir -p dist
echo "Exporting database…"
docker compose exec -T cli wp search-replace 'localhost:8893' "$STAGING_HOST" \
  --all-tables --export --quiet > dist/memoriesoflife.sql
echo "Packing uploads…"
docker compose exec -T wordpress tar -C /var/www/html/wp-content --exclude uploads/wc-logs -czf - uploads > dist/uploads.tar.gz
ls -lh dist/memoriesoflife.sql dist/uploads.tar.gz
if [ -n "${SSH_TARGET:-}" ]; then
  ssh "$SSH_TARGET" 'mkdir -p ~/mol-import'
  rsync -az --progress dist/memoriesoflife.sql dist/uploads.tar.gz scripts/server-import.sh "$SSH_TARGET:mol-import/"
  echo "Uploaded. Next: ssh $SSH_TARGET 'bash ~/mol-import/server-import.sh $SITE_PATH'"
fi

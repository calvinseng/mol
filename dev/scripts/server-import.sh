#!/usr/bin/env bash
# Runs ON THE SERVER as the site user: bash ~/mol-import/server-import.sh /sites/<domain>/files
# Replaces the staging database and uploads with the local copy. Backs up the current database first.
set -euo pipefail
WP_PATH="${1:?usage: server-import.sh <wordpress root>}"
HERE="$(cd "$(dirname "$0")" && pwd)"
cd "$WP_PATH"
HOST="$(wp option get siteurl | sed -E 's#^https?://##; s#/.*$##')"

for p in themes/forme-theme themes/mol-child plugins/forme-blocks; do
  [ -d "wp-content/$p" ] || { echo "Missing wp-content/$p: deploy the code first (push-forme.sh + GitHub deploy)."; exit 1; }
done
if ! wp plugin is-installed woocommerce; then wp plugin install woocommerce --version=11.3.1; fi
echo "WooCommerce $(wp plugin get woocommerce --field=version) (local is 11.3.1)"

wp db export "$HERE/backup-$(date +%Y%m%d-%H%M%S).sql" --quiet
wp config set table_prefix wp_ --quiet
wp db import "$HERE/memoriesoflife.sql"
wp search-replace "http://$HOST" "https://$HOST" --all-tables --quiet
wp search-replace 'http:\/\/'"$HOST" 'https:\/\/'"$HOST" --all-tables --quiet
tar -xzf "$HERE/uploads.tar.gz" -C wp-content
wp core update-db --quiet
# The import replaces the plugin list; switch the server's own plugins back on.
for p in spinupwp limit-login-attempts-reloaded; do wp plugin is-installed "$p" && wp plugin activate "$p" --quiet || true; done

wp option update blog_public 0 --quiet
PASS="$(openssl rand -base64 18)"
wp user update admin --user_pass="$PASS" --skip-email --quiet
wp rewrite flush --quiet; wp transient delete --all --quiet; wp cache flush --quiet
(wp spinupwp cache purge-site 2>/dev/null || true)

echo "Done: https://$HOST"
echo "wp-admin login: admin / $PASS  (store it now; it is not saved anywhere)"

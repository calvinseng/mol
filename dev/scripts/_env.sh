# Shared settings for the staging scripts. Reads dev/.staging.env if present.
DEV_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
[ -f "$DEV_DIR/.staging.env" ] && . "$DEV_DIR/.staging.env"
STAGING_HOST="${STAGING_HOST:-memoriesoflife.dev6.calvinseng.com}"
SITE_PATH="${SITE_PATH:-/sites/$STAGING_HOST/files}"
need_ssh() { [ -n "${SSH_TARGET:-}" ] || { echo "Set SSH_TARGET (user@host) in dev/.staging.env"; exit 1; }; }

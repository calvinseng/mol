#!/usr/bin/env bash
# Copies the Forme parent theme and forme-blocks plugin from ../forme-refactor to staging.
# Use this until forme-refactor has its own repo and deploy.
set -euo pipefail
. "$(dirname "$0")/_env.sh"; need_ssh
FORME="$(cd "$DEV_DIR/../../forme-refactor" && pwd)"
X=(--exclude .DS_Store --exclude .git)
rsync -az --delete "${X[@]}" "$FORME/forme-theme/" "$SSH_TARGET:$SITE_PATH/wp-content/themes/forme-theme/"
rsync -az --delete "${X[@]}" --exclude node_modules --exclude src --exclude 'package*.json' \
  --exclude tsconfig.json --exclude webpack.config.js --exclude CLAUDE.md \
  "$FORME/forme-blocks/" "$SSH_TARGET:$SITE_PATH/wp-content/plugins/forme-blocks/"
echo "Forme theme + blocks synced to $SSH_TARGET:$SITE_PATH"

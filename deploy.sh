#!/usr/bin/env bash
set -euo pipefail

HOST="${DEPLOY_HOST:-37.59.101.128}"
USER="${DEPLOY_USER:-sgarvl}"
REMOTE="${DEPLOY_PATH:-/home/sgarvl/htdocs/sgarvl.ch}"
SSH_KEY="${DEPLOY_SSH_KEY:-}"

ROOT="$(cd "$(dirname "$0")" && pwd)"
RSYNC_SSH=(ssh -o StrictHostKeyChecking=accept-new)
if [[ -n "$SSH_KEY" ]]; then
  RSYNC_SSH=(ssh -i "$SSH_KEY" -o IdentitiesOnly=yes -o StrictHostKeyChecking=accept-new)
fi

echo "==> Deploy sgarvl.ch -> ${USER}@${HOST}:${REMOTE}"

rsync -avz --delete \
  --exclude '.git/' \
  --exclude '.gitignore' \
  --exclude 'deploy.sh' \
  --exclude 'api/config.php' \
  -e "${RSYNC_SSH[*]}" \
  "$ROOT/" "${USER}@${HOST}:${REMOTE}/"

echo "==> Ensure api/config.php exists on server"
"${RSYNC_SSH[@]}" "${USER}@${HOST}" bash -s <<'REMOTE'
set -euo pipefail
REMOTE_PATH="/home/sgarvl/htdocs/sgarvl.ch"
CONFIG="$REMOTE_PATH/api/config.php"
EXAMPLE="$REMOTE_PATH/api/config.example.php"
if [[ ! -f "$CONFIG" && -f "$EXAMPLE" ]]; then
  cp "$EXAMPLE" "$CONFIG"
  chmod 600 "$CONFIG"
  echo "Created api/config.php from example — set Resend API key on server."
fi
chmod 755 "$REMOTE_PATH/api"
chmod 644 "$REMOTE_PATH/api/"*.php 2>/dev/null || true
chmod 600 "$CONFIG" 2>/dev/null || true
REMOTE

echo "==> Done. Check https://sgarvl.ch/"

#!/usr/bin/env bash
set -euo pipefail

HOST="${DEPLOY_HOST:-37.59.101.128}"
USER="${DEPLOY_USER:-ubuntu}"
REMOTE="${DEPLOY_PATH:-/home/sgarvl/htdocs/sgarvl.ch}"
REMOTE_TMP="${DEPLOY_TMP:-/tmp/sgarvl-deploy}"
SSH_KEY="${DEPLOY_SSH_KEY:-$HOME/.ssh/id_rsa_sierra}"

ROOT="$(cd "$(dirname "$0")" && pwd)"
SSH_OPTS=(-o StrictHostKeyChecking=accept-new -o PubkeyAcceptedAlgorithms=+ssh-rsa)
if [[ -n "$SSH_KEY" && -f "$SSH_KEY" ]]; then
  SSH_OPTS=(-i "$SSH_KEY" -o IdentitiesOnly=yes "${SSH_OPTS[@]}")
fi
RSYNC_E="ssh ${SSH_OPTS[*]}"

echo "==> Deploy sgarvl.ch -> ${USER}@${HOST}:${REMOTE}"

ssh "${SSH_OPTS[@]}" "${USER}@${HOST}" "rm -rf '${REMOTE_TMP}' && mkdir -p '${REMOTE_TMP}'"

rsync -avz --delete \
  --exclude '.git/' \
  --exclude '.gitignore' \
  --exclude '.DS_Store' \
  --exclude 'deploy.sh' \
  --exclude 'api/config.php' \
  -e "$RSYNC_E" \
  "$ROOT/" "${USER}@${HOST}:${REMOTE_TMP}/"

ssh "${SSH_OPTS[@]}" "${USER}@${HOST}" bash -s <<REMOTE
set -euo pipefail
REMOTE="${REMOTE}"
REMOTE_TMP="${REMOTE_TMP}"
sudo rsync -a --delete \
  --exclude 'api/config.php' \
  "\${REMOTE_TMP}/" "\${REMOTE}/"
sudo chown -R sgarvl:sgarvl "\${REMOTE}"
rm -rf "\${REMOTE_TMP}"
CONFIG="\${REMOTE}/api/config.php"
EXAMPLE="\${REMOTE}/api/config.example.php"
if [[ ! -f "\$CONFIG" && -f "\$EXAMPLE" ]]; then
  sudo cp "\$EXAMPLE" "\$CONFIG"
  sudo chown sgarvl:sgarvl "\$CONFIG"
  sudo chmod 600 "\$CONFIG"
  echo "Created api/config.php from example — set Resend API key on server."
fi
sudo chmod 755 "\${REMOTE}/api"
sudo chmod 644 "\${REMOTE}/api/"*.php 2>/dev/null || true
sudo chmod 600 "\$CONFIG" 2>/dev/null || true
if [[ -f "\$CONFIG" ]]; then
  echo "api/config.php present"
else
  echo "WARNING: api/config.php missing — forms will not work"
fi
REMOTE

echo "==> Done. Check https://sgarvl.ch/"

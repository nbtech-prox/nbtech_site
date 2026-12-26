#!/usr/bin/env bash
# Auto-deploy do website NBTech: puxa do GitHub e reconstroi quando ha commits novos.
# Instalado no servidor como ~/nbtech-deploy.sh e agendado por cron (*/2 * * * *).
set -euo pipefail

APP_DIR="/home/nbtech/nbtech"
LOG_FILE="$APP_DIR/deploy.log"
export PATH="/usr/local/bin:/usr/bin:/bin:$PATH"
export GIT_SSH_COMMAND="ssh -i /home/nbtech/.ssh/id_ed25519_github -o IdentitiesOnly=yes"

cd "$APP_DIR"
exec 9>"$APP_DIR/.deploy.lock"
flock -n 9 || exit 0

git fetch --quiet origin main
local_rev="$(git rev-parse HEAD)"
remote_rev="$(git rev-parse origin/main)"
[ "$local_rev" = "$remote_rev" ] && exit 0

echo "$(date -Is) novo commit $remote_rev (era $local_rev); a atualizar..." >> "$LOG_FILE"
git reset --hard --quiet origin/main
if docker compose up -d --build >> "$LOG_FILE" 2>&1; then
  echo "$(date -Is) deploy concluido em $remote_rev" >> "$LOG_FILE"
else
  echo "$(date -Is) FALHA no deploy de $remote_rev" >> "$LOG_FILE"
  exit 1
fi

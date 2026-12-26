#!/usr/bin/env bash
# Backup diário da base de dados e das imagens do website NBTech, com retenção.
# Instalado no servidor como ~/nbtech/backup.sh e agendado por cron (03:35).
set -euo pipefail

APP_DIR="/home/nbtech/nbtech"
BACKUP_DIR="${BACKUP_DIR:-/home/nbtech/nbtech-backups}"
RETENTION_DAYS="${BACKUP_RETENTION_DAYS:-30}"
LOG_FILE="$BACKUP_DIR/backup.log"

cd "$APP_DIR"
mkdir -p "$BACKUP_DIR"
chmod 700 "$BACKUP_DIR"

# Evita backups sobrepostos
exec 9>"$BACKUP_DIR/.backup.lock"
if ! flock -n 9; then
  echo "$(date -Is) já existe um backup a correr; a sair." >> "$LOG_FILE"
  exit 0
fi

timestamp="$(date +%Y-%m-%d_%H%M)"
dump_file="$BACKUP_DIR/nbtech_${timestamp}.dump"

if docker compose exec -T db pg_dump -U "${DB_USERNAME:-nbtech}" -d "${DB_DATABASE:-nbtech}" --format=custom > "${dump_file}.tmp"; then
  mv "${dump_file}.tmp" "$dump_file"
  echo "$(date -Is) backup OK: $dump_file ($(du -h "$dump_file" | cut -f1))" >> "$LOG_FILE"
else
  rm -f "${dump_file}.tmp"
  echo "$(date -Is) FALHA no backup" >> "$LOG_FILE"
  exit 1
fi

# Retenção: apagar dumps com mais de RETENTION_DAYS dias
find "$BACKUP_DIR" -maxdepth 1 -name 'nbtech_*.dump' -mtime +"$RETENTION_DAYS" -print -delete >> "$LOG_FILE" 2>&1 || true

# Cópia offsite opcional (só corre se o remoto estiver configurado no .env)
RCLONE_BIN="$HOME/bin/rclone"
R2_REMOTE="${R2_BACKUP_REMOTE:-}"
if [ -n "$R2_REMOTE" ] && [ -x "$RCLONE_BIN" ]; then
  if ! "$RCLONE_BIN" copy "$BACKUP_DIR" "$R2_REMOTE" --include "nbtech_*.dump" --log-file "$LOG_FILE" --log-level INFO; then
    echo "$(date -Is) aviso: falha na cópia para $R2_REMOTE" >> "$LOG_FILE"
  fi
  if ! "$RCLONE_BIN" delete "$R2_REMOTE" --include "nbtech_*.dump" --min-age "${RETENTION_DAYS}d" --log-file "$LOG_FILE" --log-level INFO; then
    echo "$(date -Is) aviso: falha na limpeza de $R2_REMOTE" >> "$LOG_FILE"
  fi
fi

# Manter o log pequeno
if [ -f "$LOG_FILE" ] && [ "$(wc -l < "$LOG_FILE")" -gt 2000 ]; then
  tail -n 1000 "$LOG_FILE" > "${LOG_FILE}.tmp" && mv "${LOG_FILE}.tmp" "$LOG_FILE"
fi

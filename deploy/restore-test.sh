#!/usr/bin/env bash
# Teste de restauro: restaura o dump mais recente numa BD temporária e valida.
# Também valida o último arquivo de media (tar.gz).
# Cron semanal (domingo 04:45). Escreve o resultado em ~/.monitor-state/nbtech-restore-result.
set -uo pipefail

APP_DIR="/home/nbtech/nbtech"
BACKUP_DIR="${BACKUP_DIR:-/mnt/salonos-backups/nbtech}"
LOG_FILE="$BACKUP_DIR/restore-test.log"
STATE_DIR="$HOME/.monitor-state"
TEST_DB="nbtech_restore_test"

cd "$APP_DIR"
mkdir -p "$STATE_DIR"
log() { echo "$(date -Is) $*" >> "$LOG_FILE"; }

dump=$(ls -t "$BACKUP_DIR"/nbtech_*.dump 2>/dev/null | head -1)
if [ -z "$dump" ]; then
  log "FALHA: sem dumps para testar"
  echo fail > "$STATE_DIR/nbtech-restore-result"
  exit 1
fi

# limpar restos de execuções anteriores
docker compose exec -T db dropdb -U nbtech --if-exists "$TEST_DB" >/dev/null 2>&1

if ! docker compose exec -T db createdb -U nbtech "$TEST_DB" >> "$LOG_FILE" 2>&1; then
  log "FALHA: não foi possível criar a BD de teste"
  echo fail > "$STATE_DIR/nbtech-restore-result"
  exit 1
fi

if docker compose exec -T db pg_restore -U nbtech -d "$TEST_DB" < "$dump" >> "$LOG_FILE" 2>&1 \
  && docker compose exec -T db psql -U nbtech -d "$TEST_DB" -Atc "SELECT 1 FROM users LIMIT 1" >> "$LOG_FILE" 2>&1; then
  log "OK: restauro de $dump validado"
  media=$(ls -t "$BACKUP_DIR"/nbtech_media_*.tar.gz 2>/dev/null | head -1)
  if [ -n "$media" ]; then
    if tar tzf "$media" >/dev/null 2>&1; then
      log "OK: arquivo de media $media validado"
    else
      log "FALHA: arquivo de media $media inválido"
      echo fail > "$STATE_DIR/nbtech-restore-result"
      docker compose exec -T db dropdb -U nbtech --if-exists "$TEST_DB" >/dev/null 2>&1
      exit 1
    fi
  fi
  echo ok > "$STATE_DIR/nbtech-restore-result"
else
  log "FALHA: restauro de $dump"
  echo fail > "$STATE_DIR/nbtech-restore-result"
fi

docker compose exec -T db dropdb -U nbtech --if-exists "$TEST_DB" >/dev/null 2>&1

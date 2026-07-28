#!/usr/bin/env bash
#
# Daily backup of the Postgres database and the private documents storage,
# into the same restic repository, in the same run — see ADR 006
# (docs/decisoes/006-backup-de-arquivos.md) for why.
#
# Intended to run from the VPS's crontab, once a day, as the app's deploy
# user. Reads everything from the environment (the app's .env, sourced by
# the caller) — no credential ever lives in this file or in git.
#
# Required environment:
#   RESTIC_REPOSITORY, RESTIC_PASSWORD          restic repository + encryption key
#   AWS_ACCESS_KEY_ID, AWS_SECRET_ACCESS_KEY     R2 credentials (restic reads S3-style env vars)
#   RESTIC_REPOSITORY must be an s3:<r2-endpoint>/<bucket> URL for R2.
#   DB_HOST, DB_PORT, DB_DATABASE, DB_USERNAME   same names Laravel's .env already uses
#   PGPASSWORD                                   Postgres password (pg_dump reads this, not DB_PASSWORD)
#   DOCUMENTS_PATH                               defaults to storage/app/private/documents below the app root
#
# Usage: deploy/backup.sh (run from the Laravel app root, or set APP_ROOT)

set -euo pipefail

APP_ROOT="${APP_ROOT:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
DOCUMENTS_PATH="${DOCUMENTS_PATH:-$APP_ROOT/storage/app/private/documents}"

required_vars=(RESTIC_REPOSITORY RESTIC_PASSWORD DB_HOST DB_PORT DB_DATABASE DB_USERNAME PGPASSWORD)
for var in "${required_vars[@]}"; do
    if [ -z "${!var:-}" ]; then
        echo "backup.sh: variável obrigatória $var não definida — abortando sem tentar backup parcial." >&2
        exit 1
    fi
done

log() {
    printf '[%s] %s\n' "$(date -u +%Y-%m-%dT%H:%M:%SZ)" "$1"
}

log "Iniciando backup — repositório: ${RESTIC_REPOSITORY}"

log "Dump do Postgres (${DB_DATABASE}@${DB_HOST}:${DB_PORT}) → restic (stdin, sem tocar disco local)"
pg_dump \
    --host="$DB_HOST" \
    --port="$DB_PORT" \
    --username="$DB_USERNAME" \
    --no-password \
    --format=plain \
    "$DB_DATABASE" \
    | restic backup --stdin --stdin-filename "postgres-${DB_DATABASE}.sql" --tag db --tag "$(date -u +%Y-%m-%d)"

if [ -d "$DOCUMENTS_PATH" ]; then
    log "Backup dos documentos (${DOCUMENTS_PATH})"
    restic backup "$DOCUMENTS_PATH" --tag documents --tag "$(date -u +%Y-%m-%d)"
else
    log "AVISO: ${DOCUMENTS_PATH} não existe — pulando (primeira execução, ou nenhum documento enviado ainda)."
fi

log "Aplicando retenção (30 diários, 8 semanais, 6 mensais) e liberando snapshots descartados"
restic forget --keep-daily 30 --keep-weekly 8 --keep-monthly 6 --prune

log "Verificando integridade de uma amostra dos dados já armazenados (5%)"
restic check --read-data-subset=5%

log "Backup concluído com sucesso."

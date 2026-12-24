#!/bin/bash
# Was the database backed up? Run it any day (docs/11-deployment.md, part 12.5, D-519).
# On the server:  bash deploy/backup-check.sh
# From your PC:   ssh -p PORT USER@HOST "bash domains/talabat-farida.com/farida-production/deploy/backup-check.sh"
# Changes nothing. Ends with === BACKUP OK === or === BACKUP PROBLEM ===.
set -uo pipefail
umask 077
PHP="${PHP:-/opt/alt/php85/usr/bin/php}"
command -v "$PHP" >/dev/null 2>&1 || PHP=php

cd "$(dirname "${BASH_SOURCE[0]}")/.." && [ -f artisan ] || { echo "=== BACKUP PROBLEM === the store folder was not found"; exit 1; }
OUT="$("$PHP" artisan backup:check --no-ansi --no-interaction 2>&1)"
printf '%s\n' "$OUT"
case "$OUT" in
    *"=== BACKUP OK ==="*) exit 0 ;;
    *"=== BACKUP PROBLEM ==="*) exit 1 ;;
    *) echo "=== BACKUP PROBLEM === the check itself did not run"; exit 1 ;;
esac

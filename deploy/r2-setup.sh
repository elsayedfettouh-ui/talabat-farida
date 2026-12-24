#!/bin/bash
# Turns on the nightly backup in Cloudflare R2 (docs/11-deployment.md, part 12.5, D-518).
# Run on the server, inside the app folder: bash deploy/r2-setup.sh BUCKET ENDPOINT
# Asks for the two keys without showing them, tries them on the bucket, and turns R2 on only if
# that works. If anything fails, .env goes back to what it was.
set -uo pipefail
umask 077
PHP="${PHP:-/opt/alt/php85/usr/bin/php}"
BUCKET="${1:-}"; ENDPOINT="${2:-}"

stop() { echo "R2 SETUP FAILED: $1"; exit 1; }
[ -f artisan ] && [ -f .env ] || stop "run it inside the app folder"
[[ "$BUCKET" =~ ^[a-z0-9][a-z0-9-]+$ ]] && [[ "$ENDPOINT" =~ ^https?://[^/[:space:]]+$ ]] || stop "usage: bash deploy/r2-setup.sh BUCKET https://ACCOUNT.r2.cloudflarestorage.com"
grep -q '^BACKUP_ARCHIVE_PASSWORD=.' .env || stop "BACKUP_ARCHIVE_PASSWORD is empty"
[ -f app/Backups/KeepBackups.php ] || stop "pull the new code first"

ask() { # name, length: hidden, letters a-f and digits only
    local value=""
    while true; do
        read -rsp "$1: " value || { echo; stop "cancelled, nothing changed"; }
        echo
        value="$(printf '%s' "$value" | tr -d '[:space:]')"
        [[ "$value" =~ ^[0-9a-f]+$ ]] && [ "${#value}" -eq "$2" ] && break
        echo "  Not right: it must be $2 letters and digits (got ${#value}). Copy it again."
    done
    REPLY="$value"
}
echo "Paste each key and press Enter. Nothing shows while you paste."
ask "Access Key ID" 32; KEY="$REPLY"
ask "Secret Access Key" 64; SECRET="$REPLY"

OLD="$(mktemp .env.XXXXXX)" || stop "no temporary file"
NEW="$(mktemp .env.XXXXXX)" || stop "no temporary file"
DONE=""
finish() {
    if [ -z "$DONE" ] && [ -s "$OLD" ]; then cat "$OLD" > .env; "$PHP" artisan config:cache >/dev/null 2>&1; fi
    rm -f "$OLD" "$NEW"
}
cat .env > "$OLD"
trap finish EXIT
trap 'exit 1' INT TERM

put() { # NAME value: replaces the line, or adds it at the end
    grep -v "^$1=" .env > "$NEW"
    [ -z "$(tail -c1 "$NEW")" ] || echo >> "$NEW"
    printf '%s=%s\n' "$1" "$2" >> "$NEW"
    cat "$NEW" > .env
}
put BACKUP_S3_KEY "$KEY"; put BACKUP_S3_SECRET "$SECRET"; put BACKUP_S3_REGION auto
put BACKUP_S3_BUCKET "$BUCKET"; put BACKUP_S3_ENDPOINT "$ENDPOINT"
"$PHP" artisan config:cache >/dev/null 2>&1 || stop "config:cache"

echo "Trying the bucket..."
TRY="$("$PHP" artisan tinker --execute='$d = Illuminate\Support\Facades\Storage::disk("backups"); $f = "setup-check.txt"; try { $d->put($f, "ok"); $r = $d->get($f); $l = count($d->allFiles()); $d->delete($f); echo $r === "ok" && $l > 0 && ! $d->exists($f) ? "R2-OK" : "R2-WRONG"; } catch (Throwable $e) { $p = $e->getPrevious(); echo "R2-ERROR ", method_exists($p ?? $e, "getAwsErrorCode") ? ($p ?? $e)->getAwsErrorCode() : mb_substr(($p ?? $e)->getMessage(), 0, 200); }' 2>/dev/null)"
case "$TRY" in *R2-OK*) ;; *) echo "$TRY" | grep -o 'R2-.*'; stop "the bucket did not accept the keys, .env is back to what it was" ;; esac

put BACKUP_DISK local-backups,backups
"$PHP" artisan config:cache >/dev/null 2>&1 || stop "config:cache"
DONE=1
echo "=== R2 READY ==="

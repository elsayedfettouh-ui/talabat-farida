#!/usr/bin/env bash
# Runs one stage and says whether the next may start. Never two stages in one go: a person reads the server's
# numbers (server/watch.sh) in between. Usage: BASE_URL=... USERS=25 ./run-stage.sh
set -u
cd "$(dirname "$0")" || exit 2
: "${BASE_URL:?Set BASE_URL}" "${USERS:?Set USERS}"
case "$BASE_URL" in *://talabat-farida.com*|*://www.talabat-farida.com*) echo "The live store is never loaded."; exit 2;; esac
command -v k6 >/dev/null || { echo "k6 is not installed."; exit 2; }
mkdir -p reports

# This machine must not be the limit: its CPU is sampled while k6 runs.
CPU=$(mktemp)
( while :; do awk '/^cpu /{print $2+$3+$4+$6+$7+$8, $5; exit}' /proc/stat; sleep 5; done > "$CPU" 2>/dev/null ) & WATCH=$!
k6 run k6/store.js; CODE=$?
kill "$WATCH" 2>/dev/null
TOP=$(awk 'NR>1{b=$1-pb; i=$2-pi; if(b+i>0 && 100*b/(b+i)>m) m=100*b/(b+i)} {pb=$1; pi=$2} END{printf "%d", m}' "$CPU"); rm -f "$CPU"
echo "Load machine CPU, highest 5 seconds: ${TOP}%"
[ "$TOP" -ge 80 ] && { echo "=== STOP: this machine was too busy, so the numbers are not the server's. ==="; exit 3; }
[ "$CODE" -ne 0 ] && { echo "=== STOP at ${USERS} users (k6 exit ${CODE}). Do not go higher. ==="; exit "$CODE"; }
echo "=== STAGE ${USERS} OK. Let the server rest 5 minutes, read server/watch.sh, then ask before the next one. ==="

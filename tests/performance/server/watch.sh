#!/usr/bin/env bash
# Every 5 seconds during a stage: PHP processes, their CPU and memory, and this site's MySQL connections.
# Reads only. Stop with Ctrl+C. Usage on the server: bash watch.sh farida-staging
set -u
SITE=~/domains/talabat-farida.com/${1:-farida-staging}
cd "$SITE" || exit 2
echo "time      php  cpu%  mem_mb  mysql_open  mysql_busy"
while :; do
    P=$(ps -u "$(id -u)" -o comm=,pcpu=,rss= | awk '/php/{n++; c+=$2; m+=$3} END{printf "%4d %5.0f %7.0f", n, c, m/1024}')
    M=$(php artisan tinker --execute='$p = DB::select("select command from information_schema.processlist where user = substring_index(current_user(), char(64), 1)"); echo count($p), " ", count(array_filter($p, fn ($x) => ($x->command ?? $x->COMMAND ?? "") !== "Sleep"));' 2>/dev/null | tail -1)
    printf '%s %s  %s\n' "$(date -u +%H:%M:%S)" "$P" "$(printf '%s\n' "$M" | awk '{printf "%10s %11s", $1, $2}')"
    sleep 5
done

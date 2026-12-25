#!/usr/bin/env bash
# Is staging apart from the live store? Reads both sites' settings and says "same" or "different". It never prints
# a password, a key, a user name or a database name, and it changes nothing. Run on the server, any folder.
set -u
ROOT=~/domains/talabat-farida.com
read_site() {
    (cd "$ROOT/$1" && php artisan tinker --execute='
        $h = fn ($v) => $v === null || $v === "" ? "empty" : substr(hash("sha256", (string) $v), 0, 16);
        $db = config("database.connections.".config("database.default"));
        foreach ([
            "environment" => app()->environment(), "url" => config("app.url"), "debug" => config("app.debug") ? "on" : "off",
            "queue" => config("queue.default"), "cache" => config("cache.default"), "session" => config("session.driver"), "mailer" => config("mail.default"),
            "#app key" => $h(config("app.key")), "#database" => $h($db["host"].$db["port"].$db["database"]), "#database user" => $h($db["username"]),
            "#mail key" => $h(config("mail.mailers.smtp.password")), "#google login" => $h(config("services.google.client_id")),
            "#backup place" => $h(json_encode(config("backup.backup.destination.disks")).config("filesystems.disks.backups.bucket")),
            "#order alert emails" => $h(App\Models\Setting::read("order_alert_emails")), "#measurement ids" => $h(App\Models\Setting::read("meta_pixel_id").App\Models\Setting::read("ga4_id")),
            "jobs waiting" => DB::table("jobs")->count(), "products" => App\Models\Product::count(), "orders" => App\Models\Order::count(),
        ] as $k => $v) echo $k, "=", $v, PHP_EOL;' 2>/dev/null)
}
S=$(read_site farida-staging); L=$(read_site farida-production)
[ -n "$S" ] && [ -n "$L" ] || { echo "Could not read one of the two sites; nothing is confirmed."; exit 1; }
value() { printf '%s\n' "$1" | grep -F -- "$2=" | head -1 | cut -d= -f2-; }
printf '%-30s | %-34s | %s\n' "setting" "staging" "live"
printf '%s\n' "$S" | grep '=' | cut -d= -f1 | while IFS= read -r k; do
    a=$(value "$S" "$k"); b=$(value "$L" "$k")
    case "$k" in
        \#*) if [ "$a" = empty ] && [ "$b" = empty ]; then r="empty in both"; elif [ "$a" = "$b" ]; then r="SAME AS LIVE"; elif [ "$a" = empty ]; then r="empty on staging"; else r="different"; fi; printf '%-30s | %s\n' "${k#\#}" "$r";;
        *) printf '%-30s | %-34s | %s\n' "$k" "$a" "$b";;
    esac
done
echo "machine and account              | SAME AS LIVE (one hosting plan, one user: $( [ "$(stat -c %u "$ROOT/farida-staging")" = "$(stat -c %u "$ROOT/farida-production")" ] && echo yes || echo no))"
echo "=== ISOLATION CHECK DONE ==="

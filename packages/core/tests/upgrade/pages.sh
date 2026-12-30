#!/bin/sh
# Shows a database of version 3 with its own code and, after the upgrade, with ours, and compares what readers, search
# engines and harvesters get: the records of OAI, the pages of the works and their files. Run it in the directory of an
# application, with PostgreSQL:
#
#   sh <core>/tests/upgrade/pages.sh {dump of 3.3, 3.4 or 3.5} {code of that version} {upgrade tools}
#
# What version 3 has changed itself is in pages-changed.sed, and what may be new in pages-allowed.txt, with the reasons.
# PORT is the first of two ports, usually 34501.
set -e
here=$(cd "$(dirname "$0")" && pwd)
dump=$1 code=$2 tools=$3 port=${PORT:-34501}
DB_CONNECTION=pgsql DB_HOST=${DB_HOST:-localhost} DB_PORT=${DB_PORT:-5432} DB_USERNAME=${DB_USERNAME:-$(id -un)} DB_PASSWORD=${DB_PASSWORD:-}
APP_KEY=$(sed -n 's/^APP_KEY=//p' .env) PGHOST=$DB_HOST PGPORT=$DB_PORT PGUSER=$DB_USERNAME PGPASSWORD=$DB_PASSWORD
export DB_CONNECTION DB_HOST DB_PORT DB_USERNAME DB_PASSWORD APP_KEY PGHOST PGPORT PGUSER PGPASSWORD
work=$(mktemp -d) servers=
KEEP=1 sh "$here/run.sh" "$dump" "$tools" > "$work/run.log" 2>&1 || { tail -30 "$work/run.log"; exit 1; }
kept=$(sed -n 's/^Kept: //p' "$work/run.log")
upgraded=$(echo "$kept" | cut -d , -f 1) new=$(echo "$kept" | cut -d , -f 2 | tr -d ' ') storage=$(echo "$kept" | cut -d , -f 3- | sed 's/^ //')
before=${upgraded}_before
clean() {
    # shellcheck disable=SC2086 # one or two numbers
    [ -z "$servers" ] || kill $servers 2> /dev/null || true
    for database in "$upgraded" "$new" "$before"; do dropdb --if-exists --force "$database" 2> /dev/null; done
    rm -rf "$work" "${storage:?}"
}
trap clean EXIT

createdb "$before"
psql -q -d "$before" < "$dump" > "$work/load.log" 2>&1
cp -R "$(dirname "$dump")/files" "$work/files"
WORK=$work PUBLIC_FILES_DIR=$(dirname "$dump")/public SERVE=$port sh "$here/old.sh" "$code" "$before" "$work/files" &
servers=$!
(
    export DB_DATABASE="$upgraded" LARAVEL_STORAGE_PATH="$storage" FILES_DIR="$storage/files" PUBLIC_FILES_DIR="$storage/public" APP_URL="http://127.0.0.1:$((port + 1))" CACHE_STORE=array QUEUE_CONNECTION=sync SANDBOX=true
    cd public && exec php -S "127.0.0.1:$((port + 1))" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php
) > "$work/new.log" 2>&1 &
servers="$servers $!"

context=$(psql -d "$upgraded" -At -c "select path from $(php artisan tinker --execute 'echo app(Pkp\Core\Application\ApplicationDefinition::class)->context()->table;') limit 1")
for url in "http://127.0.0.1:$port/index.php/$context" "http://127.0.0.1:$((port + 1))/$context"; do
    tries=0
    until curl -s -o /dev/null -m 30 "$url/about"; do tries=$((tries + 1)); [ $tries -lt 120 ] || { echo "Nothing answers at $url"; exit 1; }; sleep 1; done
done
php "$here/old/pages.php" "http://127.0.0.1:$port/index.php/$context" > "$work/old.txt"
sed -E -f "$here/pages-changed.sed" "$work/old.txt" | LC_ALL=C sort > "$work/before.txt"
php "$here/old/pages.php" "http://127.0.0.1:$((port + 1))/$context" | LC_ALL=C sort > "$work/after.txt"
[ "$(wc -l < "$work/before.txt")" -gt 30 ] || { echo "The old installation shows nothing:"; cat "$work/before.txt"; exit 1; }
diff "$work/before.txt" "$work/after.txt" | grep '^[<>]' > "$work/differences.txt" || true
grep -v '^#' "$here/pages-allowed.txt" > "$work/allowed.txt"
if grep -v -E -f "$work/allowed.txt" "$work/differences.txt"; then echo "Before the upgrade <, after it >"; exit 1; fi
echo "The same: $(wc -l < "$work/before.txt" | tr -d ' ') lines, $(wc -l < "$work/differences.txt" | tr -d ' ') of them new and expected."

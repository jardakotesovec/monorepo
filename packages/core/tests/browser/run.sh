#!/bin/sh
# Does the whole work of each role in a real browser, see journey.mjs. Run it in the directory of an application, after its scripts were built:
#
#   sh <core>/tests/browser/run.sh [port]
#
# It has a database of its own, <the one of the tests>_browser, which it makes anew each time. DB_DATABASE names another
# one for the tests, as in tests/run.sh. The port follows from this name, so that journeys can go on beside each other.
# CHROME is the path of a browser, if Playwright has none of its own. SHOTS is a directory for a picture of the step that
# failed, PICTURES one for a picture of every tab. ONLY names the steps to take, see journey.mjs. PATIENCE
# is how long a page may take, 8000 ms if nobody says.
here=$(cd "$(dirname "$0")" && pwd)
for directory in "$SHOTS" "$PICTURES"; do
  case "$directory" in ''|/*) ;; *) echo "SHOTS and PICTURES are whole paths, outside of the code: $directory"; exit 1 ;; esac
done
DB_DATABASE="${DB_DATABASE:-$(sed -n 's/.*name="DB_DATABASE" value="\([^"]*\)".*/\1/p' phpunit.xml)}_browser"
port=${1:-$((20000 + $(printf %s "$DB_DATABASE" | cksum | cut -d ' ' -f 1) % 10000))}
APP_ENV=local APP_DEBUG=true APP_URL="http://127.0.0.1:$port"
LARAVEL_STORAGE_PATH="$PWD/storage/framework/testing/$DB_DATABASE"
CACHE_STORE=file QUEUE_CONNECTION=sync MAIL_MAILER=array SESSION_DRIVER=file PHP_CLI_SERVER_WORKERS=6
export APP_ENV APP_DEBUG APP_URL DB_DATABASE LARAVEL_STORAGE_PATH CACHE_STORE QUEUE_CONNECTION MAIL_MAILER SESSION_DRIVER PHP_CLI_SERVER_WORKERS
# Another server would answer with its own database.
if curl -s -o /dev/null "$APP_URL"; then echo "Port $port is in use."; exit 1; fi
rm -rf "$LARAVEL_STORAGE_PATH"
for directory in app logs framework/cache/data framework/sessions framework/views; do
    mkdir -p "$LARAVEL_STORAGE_PATH/$directory"
done

php artisan migrate:fresh --force --quiet || exit 1
seed=$(php "$here/seed.php") || { echo "$seed"; exit 1; }

# Not "artisan serve": its server does not tell the application of LARAVEL_STORAGE_PATH, and would use the real caches.
application=$PWD
(cd public && exec php -d variables_order=EGPCS -S "127.0.0.1:$port" "$application/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php") > "$LARAVEL_STORAGE_PATH/logs/server.log" 2>&1 &
server=$!
# Its workers too, by their numbers: pkill can hit the programs of others.
trap 'kill $(ps -A -o pid=,ppid= | awk "\$2 == $server {print \$1}") $server' EXIT
until curl -s -o /dev/null "$APP_URL"; do sleep 0.2; done
node "$here/journey.mjs" "$APP_URL" "$seed"

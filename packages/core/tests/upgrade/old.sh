#!/bin/sh
# Upgrades a database to a version 3 of OJS, OMP or OPS, with the code of that version:
#
#   sh old.sh {code of version 3} {database} {directory for files}
#
# The code is copied first, so it is not changed. The copy gets its own configuration, and what Composer installs if
# that is missing. DB_CONNECTION, DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD and APP_KEY say the rest. With SERVE={port} it
# shows the pages of this database there and changes nothing, see pages.sh.
set -e
code=$(cd "$1" && pwd) database=$2 files=$3
copy=${WORK:?}/code/$(basename "$code")-$(sed -n 's/.*<release>\(.*\)<\/release>.*/\1/p' "$code/dbscripts/xml/version.xml")

if [ ! -f "$copy/.complete" ]; then
    rm -rf "$copy" && mkdir -p "$copy"
    (cd "$code" && tar cf - --exclude=.git --exclude=node_modules --exclude=config.inc.php .) | tar xf - -C "$copy"
    rm -rf "${copy:?}/cache" "${copy:?}/public"
    find "$copy/lib/pkp" "$copy"/plugins/*/* -maxdepth 1 -name composer.json | while read -r file; do
        directory=$(dirname "$file")
        [ -d "$directory/vendor" ] || [ -d "$directory/lib/vendor" ] || composer install --no-dev --no-interaction --quiet -d "$directory" < /dev/null
    done
    touch "$copy/.complete"
fi

run="$WORK/run/$database" && rm -rf "$run" && mkdir -p "$run"
cp -Rc "$copy/." "$run" 2> /dev/null || cp -R "$copy/." "$run"
mkdir -p "$files" "$run/public" "$run/cache/t_cache" "$run/cache/t_compile" "$run/cache/t_config" "$run/cache/_db" "$run/cache/opcache"

# No email leaves, and nothing is asked of other servers: the proxy does not answer.
cat > "$run/config.inc.php" <<CONFIG
; <?php exit; // DO NOT DELETE?>
[general]
installed = On
app_key = "$APP_KEY"
base_url = "http://$([ -z "$SERVE" ] && echo localhost || echo "127.0.0.1:$SERVE")"
session_cookie_name = PKPSID
session_lifetime = 30
time_zone = "UTC"
date_format_short = "Y-m-d"
date_format_long = "F j, Y"
datetime_format_short = "Y-m-d h:i A"
datetime_format_long = "F j, Y - h:i A"
time_format = "h:i A"
[database]
driver = $([ "$DB_CONNECTION" = pgsql ] && echo postgres9 || echo mysqli)
host = "$DB_HOST"
port = $DB_PORT
username = "$DB_USERNAME"
password = "$DB_PASSWORD"
name = $database
[i18n]
locale = en
client_charset = utf-8
connection_charset = utf8
[oai]
oai = On
repository_id = $(basename "$database")
[files]
files_dir = "$files"
public_files_dir = public
umask = 0022
[security]
salt = "not a secret"
encryption = sha1
[email]
default = log
[proxy]
http_proxy = "http://127.0.0.1:9"
https_proxy = "http://127.0.0.1:9"
[queues]
default_connection = database
default_queue = queue
job_runner = Off
[schedule]
task_runner = Off
CONFIG

cd "$run"
if [ -n "$SERVE" ]; then
    cp -R "$PUBLIC_FILES_DIR/." public
    exec php -d display_errors=0 -S "127.0.0.1:$SERVE" > "$run.log" 2>&1
fi
php -d memory_limit=-1 tools/upgrade.php upgrade > "$run.log" 2>&1 || true
# The exit code does not tell: it is 0 after some errors.
grep -q 'Successfully upgraded' "$run.log" || { grep -v '^#' "$run.log" | tail -20 | cut -c1-400; exit 1; }
# Its own jobs. The next version cannot run them.
if [ -f lib/pkp/tools/jobs.php ]; then php lib/pkp/tools/jobs.php run >> "$run.log" 2>&1; fi
rm -rf "$run"

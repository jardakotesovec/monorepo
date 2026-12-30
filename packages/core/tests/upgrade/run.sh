#!/bin/sh
# Takes a database of version 3 the whole way and checks it. Run it in the directory of an application:
#
#   sh <core>/tests/upgrade/run.sh {dump or name of a database} [{code of 3.4 or 3.5} ...] {upgrade tools}
#
# The tools are a directory that bin/upgrade-tools.sh has made. The codes are used before, one after the other: a dump of
# 3.3 with the code of 3.4 is a 3.4 that is upgraded. They must not have plugins from elsewhere: their tables stay after an
# upgrade, and are found here as a difference. A database that is named is only read. config.inc.php and files that lie
# beside a dump are used, too. With DB_CONNECTION=mysql or mariadb all of this happens there, and afterwards the tables are
# converted to utf8mb4. With STOP=1 it only tries what happens when somebody stops the upgrade in the step to 3.6, and with
# STOP=often it is interrupted all the time after that step, and goes on.
#
# OLD=damage or OLD="grow 20000 3000000" changes the database before anything else, see old/.
#
# It has two databases of its own, <the one of the tests>_old_… and …_new, and deletes them at the end, unless KEEP is set.
set -e
here=$(cd "$(dirname "$0")" && pwd)
source=$1; shift
base=${DB_DATABASE:-$(sed -n 's/.*name="DB_DATABASE" value="\([^"]*\)".*/\1/p' phpunit.xml)}
DB_CONNECTION=${DB_CONNECTION:-pgsql}
if [ "$DB_CONNECTION" = pgsql ]; then
    DB_HOST=${DB_HOST:-localhost} DB_PORT=${DB_PORT:-5432} DB_USERNAME=${DB_USERNAME:-$(id -un)} DB_PASSWORD=${DB_PASSWORD:-}
    export PGHOST="$DB_HOST" PGPORT="$DB_PORT" PGUSER="$DB_USERNAME" PGPASSWORD="$DB_PASSWORD" PGOPTIONS='--client-min-messages=warning'
    run() { psql -q -d "$1"; }
    dump() { pg_dump --no-owner --no-privileges "$@"; }
    administer() { psql -q -d postgres -c "$1"; }
else
    DB_HOST=${DB_HOST:-127.0.0.1} DB_PORT=${DB_PORT:-3306} DB_USERNAME=${DB_USERNAME:-root} DB_PASSWORD=${DB_PASSWORD:-}
    # As config:convert writes it for an old installation.
    export MYSQL_PWD="$DB_PASSWORD" DB_CHARSET=utf8 DB_COLLATION="${DB_COLLATION:-utf8_general_ci}"
    # The programs of one do not always understand the other.
    [ "$DB_CONNECTION" = mariadb ] && client=mariadb dumper=mariadb-dump || client=mysql dumper=mysqldump
    # A dump does not always name the order of letters. MariaDB would take one that version 3 never had.
    order="set @from_version_3 = 1 /*M!110201 , character_set_collations = 'utf8mb3=utf8mb3_general_ci' */"
    run() { $client -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" --init-command="$order" "$1"; }
    dump() { $dumper -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" --skip-comments --skip-lock-tables "$@"; }
    administer() { $client -h "$DB_HOST" -P "$DB_PORT" -u "$DB_USERNAME" -e "$1"; }
fi
# Version 3.3 leaves the characters of new tables to the database.
create() { administer "create database $1 ${DB_CHARSET:+character set $DB_CHARSET}"; }
key=$(printf '%s ' "$source" "$@" | cksum | cut -d ' ' -f 1)
old="${base}_old_$key" new="${base}_new_$key"
APP_KEY=$(sed -n 's/^APP_KEY=//p' .env)
LARAVEL_STORAGE_PATH="$PWD/storage/framework/testing/$old-$DB_CONNECTION" WORK="$LARAVEL_STORAGE_PATH"
FILES_DIR="$WORK/files" PUBLIC_FILES_DIR="$WORK/public"
CACHE_STORE=array QUEUE_CONNECTION=sync MAIL_MAILER=array SESSION_DRIVER=array
export DB_CONNECTION DB_HOST DB_PORT DB_USERNAME DB_PASSWORD APP_KEY LARAVEL_STORAGE_PATH WORK FILES_DIR PUBLIC_FILES_DIR CACHE_STORE QUEUE_CONNECTION MAIL_MAILER SESSION_DRIVER
for directory in app files public logs framework/cache/data framework/sessions framework/views; do
    mkdir -p "$WORK/$directory"
done

clean() {
    [ -n "$KEEP" ] && { echo "Kept: $old, $new, $WORK"; return; }
    administer "drop database if exists $old"; administer "drop database if exists $new"
    rm -rf "${WORK:?}"
}
for database in "$old" "$new"; do
    administer "drop database if exists $database"
    create "$database"
done
trap clean EXIT

if [ -f "$source" ]; then cat "$source"; else dump "$source"; fi | run "$old" > "$WORK/load.log" 2>&1
before=$(dirname "$source")
[ ! -d "$before/files" ] || cp -R "$before/files/." "$FILES_DIR"
[ ! -d "$before/public" ] || cp -R "$before/public/." "$PUBLIC_FILES_DIR"
if [ ! -f "$before/config.inc.php" ]; then
    before=$WORK
    printf '[general]\nbase_url = "http://localhost"\n[security]\nsalt = "not a secret"\n' > "$before/config.inc.php"
fi
logs="$FILES_DIR/usageStats/usageEventLogs"
[ $# -eq 1 ] || rm -rf "$logs"
# shellcheck disable=SC2086 # it can have numbers behind it
[ -z "$OLD" ] || DB_DATABASE=$old php "$here/old/run.php" ${OLD%% *} "$(basename "$PWD")" $(expr "$OLD " : '[^ ]* \(.*\)')
while [ $# -gt 1 ]; do sh "$here/old.sh" "$1" "$old" "$FILES_DIR"; shift; done
# Several of these runs can go beside each other, but not with one cache.
cp -Rc "$1" "$WORK/tools" 2> /dev/null || cp -R "$1" "$WORK/tools"

product=$(php artisan tinker --execute 'echo config("pkp.app");')
DB_DATABASE=$new php artisan migrate --force --quiet
# A sandbox asks no other server, for the list of organisations.
artisan() { SANDBOX=true DB_DATABASE=$old exec php artisan "$product:upgrade" --force --tools="$WORK/tools" --old="$before" > "$WORK/upgrade.log" 2>&1; }
forgotten() { [ ! -e "$WORK/app/upgrade-config.inc.php" ] || { echo "The file with the passwords is still there."; exit 1; }; }
upgrade() { (artisan) || { tail -30 "$WORK/upgrade.log"; exit 1; }; forgotten; }
if [ "$STOP" = 1 ]; then
    rm -rf "$logs"
    artisan & process=$!
    until grep -q 'migration: .*v3_6_0' "$WORK/upgrade.log" 2> /dev/null; do kill -0 $process || break; done
    kill -TERM $process && ! wait $process && grep -q 'stopped' "$WORK/upgrade.log" || { echo "It was not stopped:"; tail -30 "$WORK/upgrade.log"; exit 1; }
    forgotten
    (artisan) && { echo "It goes on after it was stopped."; exit 1; }
    grep -q 'did not reach its end' "$WORK/upgrade.log" || { tail -30 "$WORK/upgrade.log"; exit 1; }
    exit
fi
# 3.6 refuses while there are logs of usage of 3.3. Without them it goes on. Those of later versions are JSON and stay, as we read them.
if grep -q -v '^{' "$logs"/* 2> /dev/null; then
    (artisan) && { echo "It does not say that there are old logs."; exit 1; }
    grep -q 'cannot begin: DB: There are unprocessed log files' "$WORK/upgrade.log" || { tail -30 "$WORK/upgrade.log"; exit 1; }
    forgotten
    rm -rf "$logs"
fi
if [ "$STOP" = often ]; then
    SANDBOX=true DB_DATABASE=$old TOOLS="$WORK/tools" OLD_INSTALLATION="$before" vendor/bin/phpunit --no-progress --colors=never "$here/InterruptedUpgrade.php"
    forgotten
fi
upgrade
# The order of rows does not count, nor do the next numbers of the counters: writing the same row again uses one up. The
# marker in a dump of PostgreSQL is a new one each time.
contents() { dump "$old" | grep -v -E '^.(un)?restrict |setval|AUTO_INCREMENT=' | LC_ALL=C sort; }
contents > "$WORK/first.sql"
sed -n '/WARN/,/^$/p; /These tables have fewer rows/,/INFO/p' "$WORK/upgrade.log"
upgrade
contents > "$WORK/second.sql"
diff "$WORK/first.sql" "$WORK/second.sql" > "$WORK/again.diff" || { echo "Upgrading once more changes something:"; head -20 "$WORK/again.diff"; exit 1; }
check() { INSTALLED=$new DB_DATABASE=$old vendor/bin/phpunit --no-progress --colors=never "$here/${1:-UpgradedDatabase}.php"; }
check
[ "$OLD" != damage ] || check RepairedDatabase
[ "$DB_CONNECTION" != pgsql ] || exit 0
# And with the character set of a new installation.
DB_DATABASE=$old php artisan "$product:database:utf8mb4" --force > "$WORK/utf8mb4.log" || { tail -30 "$WORK/utf8mb4.log"; exit 1; }
export DB_CHARSET=utf8mb4 DB_COLLATION=utf8mb4_unicode_ci
administer "drop database $new"
create "$new"
DB_DATABASE=$new php artisan migrate --force --quiet
check

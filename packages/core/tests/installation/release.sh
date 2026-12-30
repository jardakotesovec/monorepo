#!/bin/sh
# Installs a release by its page and by its command, each in an empty database of PostgreSQL and of MySQL:
#
#   DB_DATABASE=… PORT=7150 sh packages/core/tests/installation/release.sh {directory made by bin/release.sh} [archive of a plugin]
#
# The plugin is then installed, tried and removed in each of them.
# It has a database of its own, <DB_DATABASE>_release, and deletes it at the end. The release is afterwards as it was.
#
#   DATABASES=mariadb       less, or another one. DB_HOST, DB_PORT, DB_USERNAME and DB_PASSWORD if it is not on this computer
#   SERVER=nginx            or apache, see web-server.sh, in place of the server of PHP
#   BELOW=/journals         the site is below this directory of a server with Apache
#   REDIS_PORT=6379         what the command installs has its cache, sessions and jobs in Redis
set -eu
here=$(cd "$(dirname "$0")" && pwd)
plugin=${2:+$(cd "$(dirname "$2")" && pwd)/$(basename "$2")}
cd "$1"

fail() { echo "FAILED: $1" >&2; grep -h ERROR storage/logs/*.log 2> /dev/null | cut -c 1-900; exit 1; }
[ -z "$(find . -type l)" ] || fail 'the release has links'
# Before "finish" can be called, which deletes .env and the files: this could be a site that somebody uses.
[ ! -e .env ] || fail 'the release is configured already'

database=${DB_DATABASE}_release
port=${PORT:-7150}
address=http://127.0.0.1:$port${BELOW:-}
server_kind=${SERVER:-php}
redis_port=${REDIS_PORT:-}
db_host=${DB_HOST:-} db_port=${DB_PORT:-} db_username=${DB_USERNAME:-} db_password=${DB_PASSWORD:-}
# A variable here would count more than the .env that is tried.
unset DB_DATABASE DB_CONNECTION DB_HOST DB_PORT DB_USERNAME DB_PASSWORD REDIS_PORT
app=$(sed -n "s/^ *'app' => '\(.*\)',/\1/p" config/pkp.php)
work=$(mktemp -d)
server=

administer() {
    php -r '
        [, $driver, $host, $port, $user, $password, $sql] = $argv;
        $address = $driver === "pgsql" ? "pgsql:host=$host;port=$port;dbname=postgres" : "mysql:host=$host;port=$port";
        (new PDO($address, $user, $password))->exec($sql);
    ' "$connection" "$host" "$at_port" "$user" "$db_password" "$1"
}
begin() {
    administer "drop database if exists $database"
    administer "create database $database"
}
clean() {
    [ -z "$server" ] || { kill "$server"; wait "$server"; } 2> /dev/null || true
    server=
    rm -rf .env storage/app/public/* public/site public/journals public/presses public/contexts bootstrap/cache/*.php storage/app/install-code.txt storage/app/private/* storage/logs/*.log storage/framework/cache/data/* storage/framework/views/*
}
finish() { clean; [ -z "${connection:-}" ] || administer "drop database if exists $database"; rm -rf "$work"; }
trap finish EXIT
status() { curl -s -o "$work/page" -w '%{http_code}' "$@"; }
expect() { [ "$1" = "$2" ] || fail "$3: $1 instead of $2"; }
serve() {
    if [ "$server_kind" = php ]; then
        (cd public && WEB_RUNNER=false exec php -S "127.0.0.1:$port" ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php > "$work/server" 2>&1) &
    else
        WEB_RUNNER=false sh "$here/web-server.sh" "$server_kind" "$PWD" "$port" "${BELOW:-}" > "$work/server" 2>&1 &
    fi
    server=$!
    for second in 1 2 3 4 5 6 7 8 9 10; do curl -s -f -o /dev/null "$address/favicon.ico" && return; sleep 1; done
    cat "$work/server" >&2
    fail 'the server does not start'
}
sign_in() {
    token=$(curl -s -c "$work/cookies" "$address/index/login" | sed -n 's/.*name="_token" value="\([^"]*\)".*/\1/p' | head -1)
    expect "$(status -b "$work/cookies" -c "$work/cookies" --data-urlencode "_token=$token" -d 'username=boss&password=long-enough' "$address/index/login")" 302 'signing in'
    expect "$(status -b "$work/cookies" "$address/index/admin")" 200 'the administration'
}
# What the configuration of a real server has to do beside the pages.
try_server() {
    expect "$(status "$address/.htaccess")" 403 'a hidden file'
    [ "$(status "$address/.env")" != 200 ] || fail 'the web server gives out .env'
    expect "$(status -w '%{http_code} %{content_type}' "$address/oai2.xsl")" '200 text/xsl; charset=utf-8' 'the style sheet of OAI'
    # Uploads can lie in public/ itself.
    case $app in ojs) contexts=journals ;; omp) contexts=presses ;; *) contexts=contexts ;; esac
    for directory in site $contexts/1; do
        mkdir -p "storage/app/public/$directory" "public/$directory"
        echo '<?php echo 6 * 7;' | tee "storage/app/public/$directory/try.php" > "public/$directory/try.php"
        expect "$(status "$address/public/$directory/try.php")" 200 'an uploaded file'
        cmp -s "$work/page" "storage/app/public/$directory/try.php" || fail 'an uploaded script runs'
        expect "$(status "$address/$directory/try.php")" 404 'an uploaded script in public/'
    done
}
try_redis() {
    logs=storage/app/private/usageStats/usageEventLogs
    mkdir -p $logs
    : > $logs/usage_events_20200101.log
    php artisan "$app:usage:process" > /dev/null
    php artisan queue:work --stop-when-empty > "$work/output"
    grep -q DONE "$work/output" || fail "there was no job in Redis: $(cat "$work/output")"
}
try_plugin() {
    name=$(tar -tzf "$plugin" | sed -n 's,/plugin.json$,,p')
    php artisan plugin:install "$plugin" > "$work/output" || fail "$(cat "$work/output")"
    php artisan plugin:list "$name" > "$work/output" || fail "$(cat "$work/output")"
    [ "$(find installed-plugins -maxdepth 1 -name '.*' -type d)" = "" ] || fail 'the installation of a plugin left something behind'
    sign_in
    php artisan plugin:remove "$name" --force > "$work/output" || fail "$(cat "$work/output")"
    [ ! -e "installed-plugins/$name" ] || fail 'the plugin is still there'
    sign_in
    echo "$app, $connection: installed and removed the plugin $name"
}

for connection in ${DATABASES:-pgsql mysql}; do
    [ $connection = pgsql ] && user=$(id -un) host=localhost at_port=5432 || user=root host=127.0.0.1 at_port=3306
    user=${db_username:-$user} host=${db_host:-$host} at_port=${db_port:-$at_port}

    begin
    serve
    expect "$(status -w '%{http_code} %{redirect_url}' "$address/")" "302 $address/index/install" 'without a configuration'
    expect "$(status "$address/index/install")" 200 'the page'
    status -d 'code=wrong' "$address/index/install" > /dev/null
    grep -q 'not the code' "$work/page" || fail 'somebody can install without the code'
    expect "$(status --data-urlencode "code@storage/app/install-code.txt" -d "url=$address&timezone=UTC&db_connection=$connection&db_host=$host&db_port=$at_port&db_database=$database&db_username=$user&locale=en" --data-urlencode "db_password=$db_password" \
        -d 'username=boss&email=boss@example.org&password=long-enough&password_confirmation=long-enough' "$address/index/install")" 200 'installing'
    grep -q "$address/index/login" "$work/page" || fail "installing by the page: $(sed -n 's/.*<li>\(.*\)<\/li>.*/\1/p' "$work/page")"
    expect "$(status "$address/index/install")" 404 'the page afterwards'
    sign_in
    clean
    echo "$app, $connection: installed by the page"

    begin
    php artisan "$app:install" --no-interaction --url="$address" --db-connection=$connection --db-host="$host" --db-port="$at_port" --db-database="$database" \
        --db-username="$user" --db-password="$db_password" \
        --admin-username=boss --admin-email=boss@example.org --admin-password=long-enough > "$work/output" || fail "$(tail -5 "$work/output")"
    [ -z "$redis_port" ] || printf 'CACHE_STORE=redis\nSESSION_DRIVER=redis\nQUEUE_CONNECTION=redis\nREDIS_PORT=%s\n' "$redis_port" >> .env
    php artisan optimize > /dev/null
    serve
    expect "$(status "$address/index/install")" 404 'the page after the command'
    sign_in
    [ "$server_kind" = php ] || try_server
    [ -z "$redis_port" ] || try_redis
    [ -z "$plugin" ] || try_plugin
    clean
    administer "drop database $database"
    echo "$app, $connection: installed by the command"
done

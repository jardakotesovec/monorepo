#!/bin/sh
# Makes the directory of the upgrade tools: the code of 3.6 that takes a database of 3.3, 3.4 or 3.5 to the tables that
# our first migrations expect. It is published beside a release, never in it.
#
#   sh packages/core/bin/upgrade-tools.sh {ojs|omp|ops} {code of 3.6} /tmp/ojs-upgrade-tools
#
# The code is a checkout of pkp/ojs, omp or ops with its submodules and without plugins from elsewhere. It is only read.
set -eu

app=$1
code=$(cd "$2" && pwd)
target=$3
app_parts="classes dbscripts docs/COPYING docs/release-notes jobs locale plugins registry schemas tools config.TEMPLATE.inc.php"
pkp_parts="classes dtd includes jobs lib locale plugins schemas templates tools xml composer.json composer.lock"

[ ! -e "$target" ] || { echo "$target is there already." >&2; exit 1; }
grep -q "<application>$app</application>\|<application>${app}2</application>" "$code/dbscripts/xml/version.xml" || { echo "This is not the code of $app: $code" >&2; exit 1; }
mkdir -p "$target/lib/pkp"

copy() {
    # shellcheck disable=SC2086 # they are lists
    tar -cf "$target/parts.tar" -C "$1" --exclude=.git --exclude=node_modules --exclude=vendor $3
    tar -xf "$target/parts.tar" -C "$2"
    rm "$target/parts.tar"
}
copy "$code" "$target" "$app_parts"
copy "$code/lib/pkp" "$target/lib/pkp" "$pkp_parts"

find "$target/lib/pkp" "$target"/plugins/*/* -maxdepth 1 -name composer.json | while read -r file; do
    composer install --quiet --no-interaction --no-dev --optimize-autoloader --working-dir="$(dirname "$file")" < /dev/null
done
# Composer gets this list from the network, and says nothing when it cannot. Without it the tools upgrade no database.
[ -s "$target/lib/pkp/lib/weblateLanguages/languages.json" ] \
    || { echo "The names of the languages are missing, and could not be fetched from raw.githubusercontent.com." >&2; exit 1; }

# What only a browser or a PDF needs is most of it.
find "$target" -type f \( -name '*.js' -o -name '*.map' -o -name '*.css' -o -name '*.less' -o -name '*.ttf' -o -name '*.otf' -o -name '*.woff*' \
    -o -name '*.png' -o -name '*.jpg' -o -name '*.gif' -o -name '*.svg' \) -delete
mkdir -p "$target/cache/t_cache" "$target/cache/t_compile" "$target/cache/t_config" "$target/cache/_db" "$target/cache/opcache"

# A number of its own tells a database that these tools have finished from one that 3.6 itself has made.
for file in version upgrade; do
    sed -e 's/3\.6\.0\.0/3.5.99.0/' "$target/dbscripts/xml/$file.xml" > "$target/dbscripts/xml/$file.new"
    mv "$target/dbscripts/xml/$file.new" "$target/dbscripts/xml/$file.xml"
done
grep -q '<release>3.5.99.0</release>' "$target/dbscripts/xml/version.xml" && grep -q '<install version="3.5.99.0">' "$target/dbscripts/xml/upgrade.xml" \
    || { echo "The code is not of version 3.6.0.0." >&2; exit 1; }

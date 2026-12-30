#!/bin/sh
# Makes the directory of a release, with everything built and without what only development needs (.gitattributes):
#
#   npm ci && npm run build:ojs && npm run build:omp && npm run build:ops
#   sh packages/core/bin/release.sh {ojs|omp|ops} VERSION /tmp/ojs-4.0.0
#
# VERSION is a tag or a commit. The scripts are those that lie in public/ now, so build them from the same version.
set -eu

app=$1
version=$2
target=$3
root=$(cd "$(dirname "$0")/../../.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
source=$work/source
mkdir "$source"

[ ! -e "$target" ] || { echo "$target is there already." >&2; exit 1; }
directory=apps/$app
git -C "$root" archive "$version" | tar -x -C "$source"

# With links to the packages, a release would work only beside them, and not on every system.
COMPOSER_MIRROR_PATH_REPOS=1 composer install --quiet --no-interaction --no-dev --optimize-autoloader --working-dir="$source/$directory"
cp -R "$root/$directory/public/build" "$root/$directory/public/build-site" "$source/$directory/public/"
rm -f "$source/$directory/bootstrap/cache/"*.php
# What is the same for all three lies in the root of the repository.
(cd "$source" && cp -R docs LICENSE README.md SECURITY.md "$directory/")

if links=$(find "$source/$directory" -type l | grep .); then
    echo "These are links, not files: $links" >&2
    exit 1
fi

mkdir -p "$(dirname "$target")"
mv "$source/$directory" "$target"

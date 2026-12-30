#!/bin/sh
# Formats these files with the pint of an application that is installed here. For lint-staged, which has only the names of
# files. In an application it is "composer lint", which formats the packages as well.
pint=$(ls "$(dirname "$0")"/../../../apps/*/vendor/bin/pint 2> /dev/null | head -1)
[ -n "$pint" ] || { echo 'Run "composer install" in one of the directories in apps/ first.' >&2; exit 1; }
exec "$pint" "$@"

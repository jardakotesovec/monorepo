#!/bin/sh
# Takes databases of 3.3, 3.4 and 3.5 of all three applications the whole way, in PostgreSQL and MySQL. One of each is
# damaged before, one is stopped in between, and one is interrupted all the time. Run it at the root:
#
#   sh packages/core/tests/upgrade/all.sh {datasets of pkp} {3.4} {3.5} {3.6}
#
# Each of the last three is a directory with the code of ojs, omp and ops, whatever comes after this in their names. They
# begin with the dump of 3.3. V33={3.3}, such a directory as well, adds the databases of 3.1 and 3.2, which 3.3 upgrades
# first. It takes about an hour. Say with APPS="omp" and DATABASES="mysql" if less is enough, or
# DATABASES="mariadb", which has no dump of 3.3 and takes that of MySQL.
here=$(cd "$(dirname "$0")" && pwd) root=$PWD failed=0
datasets=$1 v34=$2 v35=$3 v36=$4
code() { set -- "$1/$2"*; echo "$1"; }
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

# upgrade {what to say} {arguments of run.sh}
upgrade() {
    way=$1; shift
    stop='' old=''
    case $way in stopped) stop=1 ;; interrupted) stop=often ;; damaged) old=damage ;; esac
    if (
        cd "$root/apps/$app"
        STOP=$stop OLD=$old DB_CONNECTION=$database DB_DATABASE="${DB_PREFIX:-upgrade}_$app" sh "$here/run.sh" "$@"
    ) > "$work/log" 2>&1; then
        echo "OK      $app $database $way"
    else
        echo "FAILED  $app $database $way"; tail -40 "$work/log"; failed=1
    fi
}

for app in ${APPS:-ojs omp ops}; do
    tools=$work/$app
    sh "$here/../../bin/upgrade-tools.sh" "$app" "$(code "$v36" "$app")" "$tools" || { failed=1; continue; }

    for database in ${DATABASES:-pgsql mysql}; do
        dump="$datasets/$app/stable-3_3_0/$database/database.sql"
        [ -f "$dump" ] || dump="$datasets/$app/stable-3_3_0/mysql/database.sql"
        upgrade "from 3.3" "$dump" "$tools"
        upgrade "from 3.4" "$dump" "$(code "$v34" "$app")" "$tools"
        upgrade "from 3.5" "$dump" "$(code "$v35" "$app")" "$tools"
        # These did not come from 3.3, so some of their columns are others.
        upgrade "installed with 3.4" "$datasets/$app/stable-3_4_0/$database/database.sql" "$tools"
        upgrade "installed with 3.5" "$datasets/$app/stable-3_5_0/$database/database.sql" "$tools"
        upgrade "damaged" "$dump" "$tools"
        upgrade "stopped" "$dump" "$tools"
        upgrade "interrupted" "$dump" "$tools"
        [ -n "$V33" ] || continue

        for older in "$datasets/$app"/3.1* "$datasets/$app"/stable-3_2*; do
            dump="$older/$database/database.sql"
            [ ! -f "$dump" ] || upgrade "from $(basename "$older")" "$dump" "$(code "$V33" "$app")" "$tools"
        done
    done
    rm -rf "$tools"
done
exit $failed

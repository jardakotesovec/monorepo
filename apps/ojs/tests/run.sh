#!/bin/sh
# Runs the tests and prints only what matters: the failures and the totals.
#
#   tests/run.sh                    everything, in parallel; each process has its own database
#   tests/run.sh --filter=Category  a part, in one process
#
# TEST_PROCESSES sets the number of processes (default 5).
# Runs against different databases can go on at the same time: each has its own
# directory for faked disks, caches and locks.
LARAVEL_STORAGE_PATH="$PWD/storage/framework/testing/${DB_CONNECTION:-pgsql}-${DB_DATABASE:-default}"
export LARAVEL_STORAGE_PATH
for directory in app logs framework/cache/data framework/sessions framework/testing framework/views; do
    mkdir -p "$LARAVEL_STORAGE_PATH/$directory"
done

# Every test starts the application anew. Without its cache PHP would compile the same files each time, and keep them all.
opcache="-d opcache.enable_cli=1 -d opcache.max_accelerated_files=20000"

out=$(mktemp)
if [ $# -eq 0 ]; then
    # Names of its temporary files are made from the time: two runs at once need a directory each.
    mkdir -p "$LARAVEL_STORAGE_PATH/paratest"
    LARAVEL_PARALLEL_TESTING=1 vendor/bin/paratest --passthru-php="$opcache" --runner='\Illuminate\Testing\ParallelRunner' \
        --tmp-dir="$LARAVEL_STORAGE_PATH/paratest" --processes="${TEST_PROCESSES:-5}" --no-progress --colors=never > "$out" 2>&1
else
    php $opcache vendor/bin/phpunit --no-progress --colors=never "$@" > "$out" 2>&1
fi
status=$?
grep -v -E '^#[0-9]+ |^$|vendor/|^Stack trace|^\{main\}|^PHPUnit |^ParaTest |^Processes|^Runtime|^Configuration' "$out" | cut -c1-400 | uniq | head -${LINES_MAX:-80}
# A crash before the first test is in the lines left out above.
if [ $status -ne 0 ] && ! grep -q 'Tests: [0-9]' "$out"; then
    grep -v '^$' "$out" | cut -c1-400 | head -20
fi
rm -f "$out"; exit $status

<?php

namespace Pkp\Core\Testing;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Console\Commands\RebuildSearchIndex;

/** For tests that search for words. */
trait FillsSearchIndex
{
    protected function fillSearchIndex(): void
    {
        $this->artisan(RebuildSearchIndex::class)->assertSuccessful();

        // The full-text index of MySQL only knows what is committed. So the test has to clean up.
        if (DB::getDriverName() !== 'pgsql') {
            DB::commit();
            $this->beforeApplicationDestroyed(fn () => Schema::withoutForeignKeyConstraints(function () {
                $filledByMigrations = ['migrations', 'credit_roles'];
                foreach (array_diff(Schema::getTableListing(DB::getDatabaseName(), schemaQualified: false), $filledByMigrations) as $table) {
                    DB::table($table)->delete();
                }
            }));
        }
    }
}

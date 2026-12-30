<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

/** What the core expects of the database of every application. */
final class DatabaseTest extends TestCase
{
    use RefreshDatabase;

    /** Laravel has connections of its own, which would do without it. PostgreSQL reads like this anyway. */
    public function test_whoever_waited_for_a_lock_reads_what_is_there_now(): void
    {
        foreach (['mysql', 'mariadb'] as $name) {
            $this->assertSame('READ COMMITTED', config("database.connections.$name.isolation_level"));
        }

        if (DB::getDriverName() !== 'pgsql') {
            // MariaDB before 11.1 has only the older name.
            $level = DB::select("show variables where variable_name in ('transaction_isolation', 'tx_isolation')");
            $this->assertSame('READ-COMMITTED', $level[0]->Value);
        }
    }

    /** Databases that were upgraded from version 3 had no default for it. */
    public function test_the_application_says_when_a_version_was_made(): void
    {
        $this->travelTo('2026-03-04 05:06:07');
        $this->createSite();
        $submission = Submission::factory()->create(['context_id' => Context::factory()->create()->id])->fresh();

        $this->assertSame('2026-03-04 05:06:07', $submission->currentPublication->created_at->toDateTimeString());
    }
}

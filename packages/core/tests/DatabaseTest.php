<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use RuntimeException;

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

    /** One within another, as most actions of an import are. PostgreSQL has locks for 6,400 of them, for all databases together. */
    public function test_transactions_that_have_ended_hold_no_locks(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->markTestSkipped('MySQL replaces a savepoint by the next one with the same name.');
        }

        $this->createSite();
        $locks = fn () => DB::scalar("select count(*) from pg_locks where pid = pg_backend_pid() and locktype = 'transactionid'");
        $write = fn () => DB::transaction(fn () => DB::transaction(fn () => Context::factory()->create()));
        $fail = fn () => rescue(fn () => DB::transaction(function () use ($write) {
            $write();

            throw new RuntimeException;
        }), report: false);
        DB::transaction(function () use ($locks, $write, $fail) {
            $write();
            $before = $locks();
            array_map($write, range(1, 5));
            array_map($fail, range(1, 5));
            $write();

            $this->assertSame($before, $locks());
        });
    }

    public function test_an_inner_transaction_that_fails_takes_back_only_what_it_did(): void
    {
        $this->createSite();
        DB::transaction(function () {
            DB::transaction(fn () => Context::factory()->create(['path' => 'before']));

            try {
                DB::transaction(function () {
                    DB::transaction(fn () => Context::factory()->create(['path' => 'within']));

                    throw new RuntimeException;
                });
            } catch (RuntimeException) {
            }

            DB::transaction(fn () => Context::factory()->create(['path' => 'after']));
        });

        $this->assertEqualsCanonicalizing(['before', 'after'], Context::query()->pluck('path')->all());
    }
}

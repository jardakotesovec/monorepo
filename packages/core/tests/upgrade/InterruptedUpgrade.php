<?php

namespace Pkp\Core\Tests\Upgrade;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Testing\TestCase;
use RuntimeException;

/**
 * Upgrades the database in DB_DATABASE, and is interrupted again and again: after the first statement that changes
 * something, the next time after two, and so on, until a migration comes to its end and the next one begins. The step to
 * 3.6 is left alone, it cannot go on. run.sh calls this with STOP=often, and looks at the result.
 */
final class InterruptedUpgrade extends TestCase
{
    /** Interrupted before the statement was sent. */
    private const string INTERRUPTED = 'Somebody has pulled the plug.';

    /** How many statements are left before the next interruption. */
    private int $left = PHP_INT_MAX;

    /** Those of the tests would make tables, too. */
    protected function examplePlugins(): array
    {
        return [];
    }

    public function test_it_goes_on_wherever_it_was_interrupted(): void
    {
        DB::beforeExecuting(function (string $sql) {
            // The first thing after the step to 3.6.
            if (preg_match('/^create table .migrations./', $sql) === 1) {
                $this->left = 1;
            }

            if (preg_match('/^\s*(select|show|with|set|pragma)\b/i', $sql) === 0 && $this->left-- === 0) {
                throw new RuntimeException(self::INTERRUPTED);
            }
        });

        $interruptions = $done = 0;
        $statements = 1;

        while (! $this->upgrade()) {
            $interruptions++;
            $now = Schema::hasTable('migrations') ? DB::table('migrations')->count() : 0;
            $statements = $now === $done ? $statements + max(1, intdiv($statements, 10)) : 1;
            $this->left = $statements;
            $done = $now;
        }

        fwrite(STDOUT, "Interrupted $interruptions times.\n");
        $this->assertGreaterThan(20, $interruptions);
        $this->assertNotNull(InstalledVersion::current());
    }

    /** @return bool whether it came to its end */
    private function upgrade(): bool
    {
        try {
            $this->artisan(config('pkp.app').':upgrade', ['--force' => true, '--tools' => getenv('TOOLS'), '--old' => getenv('OLD_INSTALLATION')])->assertSuccessful()->run();
        } catch (RuntimeException $exception) {
            // Laravel puts it into its own.
            if (! str_contains($exception->getMessage(), self::INTERRUPTED)) {
                throw $exception;
            }

            while (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            return false;
        }

        return true;
    }
}

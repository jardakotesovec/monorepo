<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Database\Migrations\Migrator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Application\ApplicationDefinition;

/**
 * The first migrations make the tables of version 3.6. A database of 3.6 has them already, so they are only marked as done,
 * and the newer ones run.
 */
final readonly class Baseline
{
    /** What the upgrade tools write down when they are done. The database of 3.6 itself, from its development, is the same. */
    public const string MADE_BY_TOOLS = '3.5.99';

    private const string PREFIX = '2026_01_01_';

    /** The batch of the first migrations in a database that began with version 3. Laravel gives numbers from 1 to what it runs. */
    public const int BEFORE_ANY_BATCH = 0;

    public function __construct(private Migrator $migrator, private ApplicationDefinition $application) {}

    public function state(): BaselineState
    {
        return match (true) {
            // Before anything else: its first migrations would run, and then nobody could use it any more.
            $this->isOfAnotherApplication() => BaselineState::OtherApplication,
            Schema::hasTable('migrations') && DB::table('migrations')->exists() => BaselineState::Adopted,
            LegacyStep::isUnfinished() => BaselineState::Unfinished,
            ! Schema::hasTable('versions') => BaselineState::Empty,
            default => $this->stateOfVersion3(),
        };
    }

    private function stateOfVersion3(): BaselineState
    {
        $installed = DB::table('versions')->where(['product_type' => 'core', 'current' => 1])->first(['major', 'minor', 'revision']);
        $number = $installed === null ? '0' : "$installed->major.$installed->minor.$installed->revision";

        return match (true) {
            version_compare($number, '3.3', '<'), version_compare($number, '3.7', '>=') => BaselineState::TooOld,
            version_compare($number, self::MADE_BY_TOOLS, '<') => BaselineState::BeforeVersion36,
            default => BaselineState::Version36,
        };
    }

    public function adopt(): void
    {
        // Written in another format. Everybody signs in again.
        DB::table('sessions')->delete();

        if (! $this->migrator->repositoryExists()) {
            $this->migrator->getRepository()->createRepository();
        }

        // All of it or nothing.
        DB::transaction(function () {
            DB::table('migrations')->insert(array_map(fn (string $name) => ['migration' => $name, 'batch' => self::BEFORE_ANY_BATCH], $this->migrations()));
            // None is the current one until this upgrade has reached its end, see ApplicationVersion.
            DB::table('versions')->where('product_type', 'core')->update(['current' => 0]);
        });
    }

    /** @return list<string> migrations that an upgrade runs */
    public function pending(): array
    {
        $done = $this->state() === BaselineState::Adopted ? $this->migrator->getRepository()->getRan() : $this->migrations();

        return array_values(array_diff($this->all(), $done));
    }

    /** @return list<string> */
    private function migrations(): array
    {
        return array_values(array_filter($this->all(), fn (string $name) => str_starts_with($name, self::PREFIX)));
    }

    private function isOfAnotherApplication(): bool
    {
        $products = Schema::hasTable('versions') ? DB::table('versions')->where('product_type', 'core')->pluck('product') : collect();

        return $products->isNotEmpty() && ! $products->contains($this->application->product());
    }

    /** @return list<string> those of the core, of plugins and of the application */
    private function all(): array
    {
        return array_keys($this->migrator->getMigrationFiles([...$this->migrator->paths(), database_path('migrations')]));
    }
}

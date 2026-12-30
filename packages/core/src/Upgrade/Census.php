<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Support\AssocType;

/**
 * How many of everything there are, to see after an upgrade whether something is missing. It is kept in a file until the
 * end, so an upgrade that was interrupted still knows the numbers of the beginning.
 */
final readonly class Census
{
    public function __construct(private Filesystem $files) {}

    /** @param bool $isAnew whether numbers that are still there are from another try, before the backup was restored */
    public function begin(bool $isAnew): void
    {
        if ($isAnew || $this->files->missing($this->path())) {
            $this->files->replace($this->path(), json_encode($this->count(), JSON_PRETTY_PRINT));
        }
    }

    /** @return list<string> a line for each table that has fewer rows than before */
    public function finish(): array
    {
        if ($this->files->missing($this->path())) {
            return [];
        }

        $now = $this->count();
        $lines = [];

        foreach ($this->files->json($this->path()) as $table => $before) {
            if (($now[$table] ?? 0) < $before) {
                $lines[] = "$table: ".($now[$table] ?? 0)." of $before";
            }
        }

        $this->files->delete($this->path());

        return $lines;
    }

    /** @return array<string, int> by table, of those that are there */
    private function count(): array
    {
        return collect([...array_values(AssocType::models()), Decision::class, Doi::class, UserGroupMembership::class])
            ->map(fn (string $model) => new $model()->getTable())->unique()->sort()
            ->filter(fn (string $table) => Schema::hasTable($table))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }

    private function path(): string
    {
        return storage_path('app/upgrade.json');
    }
}

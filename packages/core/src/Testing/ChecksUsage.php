<?php

namespace Pkp\Core\Testing;

use BackedEnum;
use Pkp\Core\Usage\DailyTable;
use Pkp\Core\Usage\UsageTables;

/** For the tests of the applications: what is written into the log has to be counted, and in one table only. */
trait ChecksUsage
{
    /** @param list<BackedEnum> $types all kinds of visits */
    protected function assertEachVisitIsCountedOnce(array $types): void
    {
        $tables = app(UsageTables::class);

        foreach ($types as $type) {
            $counting = array_values(array_filter($tables->daily(), fn (DailyTable $table) => isset($table->types[$type->value])));
            $this->assertCount(1, $counting, "UsageTables::daily() has to count a visit of the kind $type->name in one table.");

            $needed = ['context_id', ...$counting[0]->types[$type->value]];
            $this->assertSame([], array_diff($needed, $counting[0]->by), "Without these columns in {$counting[0]->name} no $type->name is ever counted.");
            $this->assertSame([], array_diff($needed, array_keys($tables->references())), "Without these columns in UsageTables::references() no $type->name is ever counted.");
        }
    }
}

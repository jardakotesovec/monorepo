<?php

namespace App\Console\Commands\Concerns;

use App\ImportExport\RunFailed;
use App\Models\Journal;
use App\Support\CurrentJournal;

/** For a command with the argument "journal". */
trait WorksInJournal
{
    /** Lets a closure work for the journal, so that its plugins are there, and shows what stops it. */
    private function inJournal(callable $work): int
    {
        try {
            $journal = $this->journal();

            return app(CurrentJournal::class)->run($journal, fn () => $work($journal));
        } catch (RunFailed $failure) {
            $this->components->error($failure->getMessage());

            return self::INVALID;
        }
    }

    /** @throws RunFailed */
    private function journal(): Journal
    {
        $path = $this->argument('journal');

        return Journal::query()->firstWhere('path', $path) ?? throw new RunFailed("There is no journal with the path [$path].");
    }
}

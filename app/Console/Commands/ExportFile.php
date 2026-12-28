<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsTools;
use App\ImportExport\Export;
use App\ImportExport\Operation;
use App\ImportExport\RunFailed;
use App\Models\Journal;
use Illuminate\Console\Command;

final class ExportFile extends Command
{
    use RunsTools;

    protected $signature = 'ojs:export
        {tool : Name of the tool, e.g. native}
        {journal : Path of the journal}
        {file : The file to write}
        {operation? : What to export, e.g. issues}
        {ids?* : Ids of what to export, everything otherwise}
        {--option=* : name=value}';

    protected $description = 'Export content of a journal into a file';

    public function handle(): int
    {
        return $this->inJournal(function (Journal $journal) {
            $tool = $this->tool();
            $operation = $this->operation($tool, $this->argument('operation'), Export::class);
            $file = $this->argument('file');

            if (! is_dir(dirname($file)) || ! is_writable(is_file($file) ? $file : dirname($file))) {
                throw new RunFailed("The file [$file] cannot be written.");
            }

            return $this->carryOut($journal, $tool, $operation, null, $file, $this->ids($operation, $journal));
        });
    }

    /**
     * @return list<int>|null
     *
     * @throws RunFailed
     */
    private function ids(Operation $operation, Journal $journal): ?array
    {
        $ids = $this->argument('ids');

        if ($ids === []) {
            return null;
        }

        $selection = $operation instanceof Export ? $operation->selects() : null;
        $found = $selection?->of($journal)->whereKey(array_filter($ids, ctype_digit(...)))->get()->modelKeys() ?? [];

        if ($missing = array_diff($ids, $found)) {
            throw new RunFailed('There is nothing with the id '.implode(', ', $missing).' to export in this journal.');
        }

        return array_map(intval(...), array_values($ids));
    }
}

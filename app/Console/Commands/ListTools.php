<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\WorksInJournal;
use App\Fields\Field;
use App\ImportExport\Import;
use App\ImportExport\Tools;
use App\Models\Journal;
use Illuminate\Console\Command;

final class ListTools extends Command
{
    use WorksInJournal;

    protected $signature = 'ojs:tools {journal : Path of the journal}';

    protected $description = 'Show what can be imported and exported in a journal';

    public function handle(Tools $tools): int
    {
        return $this->inJournal(function (Journal $journal) use ($tools) {
            $rows = [];

            foreach ($tools->all() as $tool) {
                foreach ($tool->operations() as $operation) {
                    $options = array_map(fn (Field $field) => $field->jsonName(), $operation->options($journal, null));
                    $rows[] = [$operation instanceof Import ? 'ojs:import' : 'ojs:export', $tool->name(), $operation->name(), $operation->title(), implode(', ', $options)];
                }
            }

            $this->table(['Command', 'Tool', 'Operation', '', 'Options'], $rows);

            return self::SUCCESS;
        });
    }
}

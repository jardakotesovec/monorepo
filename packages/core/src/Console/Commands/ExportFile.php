<?php

namespace Pkp\Core\Console\Commands;

use Pkp\Core\Console\Commands\Concerns\RunsTools;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Operation;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\Models\Context;

final class ExportFile extends ApplicationCommand
{
    use RunsTools;

    protected $signature = 'app:export
        {tool : Name of the tool, e.g. native}
        {context : Its path in the address, e.g. publicknowledge}
        {file : The file to write}
        {operation? : What to export, if the tool has more than one export}
        {ids?* : Ids of what to export, everything otherwise}
        {--option=* : name=value}';

    protected $description = 'Export content into a file';

    public function handle(): int
    {
        return $this->inContext(function (Context $context) {
            $tool = $this->tool();
            $operation = $this->operation($tool, $this->argument('operation'), Export::class);
            $file = $this->argument('file');

            if (! is_dir(dirname($file)) || ! is_writable(is_file($file) ? $file : dirname($file))) {
                throw new RunFailed("The file [$file] cannot be written.");
            }

            return $this->carryOut($context, $tool, $operation, null, $file, $this->ids($operation, $context));
        });
    }

    /**
     * @return list<int>|null
     *
     * @throws RunFailed
     */
    private function ids(Operation $operation, Context $context): ?array
    {
        $ids = $this->argument('ids');

        if ($ids === []) {
            return null;
        }

        $selection = $operation instanceof Export ? $operation->selects() : null;
        $found = $selection?->of($context)->whereKey(array_filter($ids, ctype_digit(...)))->get()->modelKeys() ?? [];

        if ($missing = array_diff($ids, $found)) {
            throw new RunFailed('There is nothing with the id '.implode(', ', $missing).' to export here.');
        }

        return array_map(intval(...), array_values($ids));
    }
}

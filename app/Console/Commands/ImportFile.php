<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsTools;
use App\ImportExport\Import;
use App\ImportExport\RunFailed;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Console\Command;

final class ImportFile extends Command
{
    use RunsTools;

    protected $signature = 'ojs:import
        {tool : Name of the tool, e.g. native}
        {journal : Path of the journal}
        {file : The file to read}
        {operation? : If the tool has more than one import}
        {--user= : Username of the person who is noted as the one who did it}
        {--option=* : name=value}';

    protected $description = 'Import a file into a journal';

    public function handle(): int
    {
        return $this->inJournal(function (Journal $journal) {
            $tool = $this->tool();
            $operation = $this->operation($tool, $this->argument('operation'), Import::class);
            $file = realpath($this->argument('file'));

            if ($file === false || ! is_file($file) || ! is_readable($file)) {
                throw new RunFailed("The file [{$this->argument('file')}] cannot be read.");
            }

            return $this->carryOut($journal, $tool, $operation, $this->user(), $file, null);
        });
    }

    /** @throws RunFailed */
    private function user(): ?User
    {
        $name = $this->option('user');

        return $name === null ? null : User::query()->whereLogin('username', $name)->first()
            ?? throw new RunFailed("There is no user [$name].");
    }
}

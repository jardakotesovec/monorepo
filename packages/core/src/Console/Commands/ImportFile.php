<?php

namespace Pkp\Core\Console\Commands;

use Pkp\Core\Console\Commands\Concerns\RunsTools;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

final class ImportFile extends ApplicationCommand
{
    use RunsTools;

    protected $signature = 'app:import
        {tool : Name of the tool, e.g. native}
        {context : Its path in the address, e.g. publicknowledge}
        {file : The file to read}
        {operation? : If the tool has more than one import}
        {--user= : Username of the person who is noted as the one who did it}
        {--option=* : name=value}';

    protected $description = 'Import a file';

    public function handle(): int
    {
        return $this->inContext(function (Context $context) {
            $tool = $this->tool();
            $operation = $this->operation($tool, $this->argument('operation'), Import::class);
            $file = realpath($this->argument('file'));

            if ($file === false || ! is_file($file) || ! is_readable($file)) {
                throw new RunFailed("The file [{$this->argument('file')}] cannot be read.");
            }

            return $this->carryOut($context, $tool, $operation, $this->user(), $file, null);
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

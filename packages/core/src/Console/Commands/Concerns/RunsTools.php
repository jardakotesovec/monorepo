<?php

namespace Pkp\Core\Console\Commands\Concerns;

use Illuminate\Support\Facades\Validator;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Fields\Field;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Operation;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\ImportExport\Runner;
use Pkp\Core\ImportExport\Tools;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;
use Symfony\Component\Console\Helper\ProgressBar;

/** Runs a tool at once and tells how it went. The command has a "context", "tool", "file" and "--option". */
trait RunsTools
{
    use WorksInContext;

    /** @throws RunFailed */
    private function tool(): ImportExportTool
    {
        $name = $this->argument('tool');

        return app(Tools::class)->find($name)
            ?? throw new RunFailed("There is no tool [$name], or it is switched off here. See: php artisan ".self::named("tools {$this->argument('context')}"));
    }

    /**
     * @param  class-string<Operation>  $type
     *
     * @throws RunFailed
     */
    private function operation(ImportExportTool $tool, ?string $name, string $type): Operation
    {
        $operations = array_filter($tool->operations(), fn (Operation $operation) => $operation instanceof $type);
        $names = implode(', ', array_map(fn (Operation $operation) => $operation->name(), $operations));

        if ($name === null && count($operations) === 1) {
            return array_first($operations);
        }

        return array_find($operations, fn (Operation $operation) => $operation->name() === $name)
            ?? throw new RunFailed("[{$tool->name()}] can do this here: ".($names ?: 'nothing').'.');
    }

    /**
     * @return array<string, mixed> by the names of Operation::options()
     *
     * @throws RunFailed
     */
    private function chosenOptions(Operation $operation, Context $context): array
    {
        $fields = array_column(array_map(fn (Field $field) => ['name' => $field->jsonName(), 'field' => $field], $operation->options($context, null)), 'field', 'name');
        $chosen = [];

        foreach ($this->option('option') as $option) {
            [$name, $value] = [...explode('=', $option, 2), '1'];

            if (! isset($fields[$name])) {
                throw new RunFailed("There is no option [$name]. There are: ".(implode(', ', array_keys($fields)) ?: 'none').'.');
            }

            $chosen[$name] = match ($value) {
                'true', 'yes' => true,
                'false', 'no' => false,
                default => $value,
            };
        }

        $rules = array_merge(...array_values(array_map(fn (Field $field) => $field->validationRules($context->formLocales(), creating: true), $fields)) ?: [[]]);
        $validator = Validator::make($chosen, $rules);

        if ($validator->fails()) {
            throw new RunFailed(implode(' ', $validator->errors()->all()));
        }

        return collect($chosen)->mapWithKeys(fn (mixed $value, string $name) => [$fields[$name]->name => $value])->all();
    }

    /**
     * @param  list<int>|null  $ids
     *
     * @throws RunFailed
     */
    private function carryOut(Context $context, ImportExportTool $tool, Operation $operation, ?User $user, string $file, ?array $ids): int
    {
        $isImport = $operation instanceof Import;
        $run = ToolRun::create([
            'context_id' => $context->id,
            'user_id' => $user?->id,
            'tool' => $tool->name(),
            'operation' => $operation->name(),
            'input' => ['ids' => $ids, 'options' => $this->chosenOptions($operation, $context)],
            'source_name' => $isImport ? basename($file) : null,
            'result_name' => $isImport ? null : basename($file),
        ]);

        try {
            $bar = $this->output->createProgressBar();
            $hasBegun = app(Runner::class)->handle(
                $run,
                inConsole: true,
                source: $isImport ? $file : null,
                target: $isImport ? null : $file,
                onProgress: fn (int $done, ?int $total) => $this->show($bar, $done, $total),
            );
            $bar->clear();

            if (! $hasBegun) {
                throw new RunFailed('Something else is imported here at the moment. Try again when it is done.');
            }

            return $this->tell($run);
        } finally {
            // Only this command needs it.
            $run->delete();
        }
    }

    private function show(ProgressBar $bar, int $done, ?int $total): void
    {
        $total === null || $bar->setMaxSteps($total);
        $bar->setProgress($done);
    }

    private function tell(ToolRun $run): int
    {
        $report = $run->outcome();

        foreach ($report->messages() as $message) {
            $text = ($message['place'] === null ? '' : "{$message['place']}: ").$message['text'];
            $message['level'] === 'error' ? $this->components->error($text) : $this->components->warn($text);
        }

        if ($hidden = array_sum($report->counts()) - count($report->messages())) {
            $this->line("… and $hidden more.");
        }

        foreach ($report->kinds() as $kind => $count) {
            $this->line("$kind: $count");
        }

        return $report->hasErrors() ? self::FAILURE : self::SUCCESS;
    }
}

<?php

namespace BooksCsv;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\RunFailed;
use Pkp\Core\Localization\Languages;
use Pkp\Core\References\Identifiers;
use Pkp\Core\Rules\DoiName;

/** Checks every line, and lets Books make a book of it. */
final class ImportBooks extends Import
{
    public function __construct(private readonly Books $books, private readonly Identifiers $identifiers, private readonly DoiAssigner $dois) {}

    public function name(): string
    {
        return 'import';
    }

    public function title(): string
    {
        return __('plugins.importexport.csv.import');
    }

    public function description(): string
    {
        return __('plugins.importexport.csv.import.description', ['columns' => implode(', ', Table::COLUMNS)]);
    }

    public function accepts(): array
    {
        return ['csv', 'txt', 'tsv'];
    }

    public function run(Run $run): void
    {
        $done = 0;

        foreach (new Table($run->source())->rows() as $line => $row) {
            $this->takeRow($row, __('plugins.importexport.csv.line', ['line' => $line]), $run);
            $run->progress(++$done);
        }

        if ($run->report->items() === [] && ! $run->report->hasErrors()) {
            throw new RunFailed(__('plugins.importexport.csv.nothing', ['press' => $run->context->path]));
        }
    }

    /** @param array<string, string> $row */
    private function takeRow(array $row, string $place, Run $run): void
    {
        if ($row['pressPath'] !== $run->context->path) {
            $run->report->warning(__('plugins.importexport.csv.otherPress', ['press' => $row['pressPath']]), $place);

            return;
        }

        $row['locale'] = Languages::renamed($run->context->submissionLocales())[$row['locale']] ?? $row['locale'];
        $row['doi'] = $this->identifiers->bare('doi', $row['doi']) ?? $row['doi'];
        $row['filename'] = $this->fileOf($row, $run, $place);
        $validator = Validator::make($row, $this->rules($run));

        foreach ($validator->errors()->messages() as $column => $messages) {
            array_map(fn (string $message) => $run->report->error($message, "$place, $column"), $messages);
        }

        if ($validator->passes()) {
            $this->books->create($row, $run, $place);
        }
    }

    /** @return array<string, list<mixed>> */
    private function rules(Run $run): array
    {
        return [
            'title' => ['required'],
            'locale' => ['required', Rule::in($run->context->submissionLocales())],
            'year' => ['bail', 'nullable', 'digits:4', 'numeric', 'min:1000'],
            'filename' => ['nullable', fn (string $column, string $path, Closure $fail) => is_file($path) && is_readable($path) || $fail(__('plugins.importexport.csv.noFile', ['file' => $path]))],
            'doi' => ['bail', 'nullable', 'max:255', new DoiName, fn (string $column, string $doi, Closure $fail) => $this->dois->isFree($doi) || $fail(__('doi.editor.doiSuffixCustomIdentifierNotUnique'))],
        ];
    }

    /**
     * Beside the table, or where the command was called. Whoever uploads a table in the browser could name any file of the
     * server, so then nothing is read.
     *
     * @param  array<string, string>  $row
     */
    private function fileOf(array $row, Run $run, string $place): string
    {
        $name = $row['filename'];

        if ($name === '') {
            return '';
        }

        if (! $run->inConsole) {
            $run->report->warnIfDone(__('plugins.importexport.csv.fileNotRead', ['file' => $name]), $place);

            return '';
        }

        $beside = dirname($run->source())."/$name";

        return is_file($beside) ? $beside : $name;
    }
}

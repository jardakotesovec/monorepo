<?php

namespace Tests\Feature\ImportExport;

use App\Access\JournalPermission;
use App\Enums\ToolRunStatus;
use App\Extensions\Contracts\ImportExportTool;
use App\Fields\Field;
use App\ImportExport\Export;
use App\ImportExport\Import;
use App\ImportExport\Run;
use App\ImportExport\Selection;
use App\Models\Journal;
use App\Models\Section;
use App\Models\ToolRun;
use App\Models\User;
use RuntimeException;

/** Reads a section from every line and writes the numbers of the submissions. */
final class NotesTool implements ImportExportTool
{
    public function name(): string
    {
        return 'notes';
    }

    public function title(): string
    {
        return 'Notes';
    }

    public function description(): string
    {
        return 'Plain lines.';
    }

    public function permission(): JournalPermission
    {
        return JournalPermission::ManageSettings;
    }

    public function operations(): array
    {
        return [
            new class extends Import
            {
                public function name(): string
                {
                    return 'read';
                }

                public function title(): string
                {
                    return 'Read';
                }

                public function accepts(): array
                {
                    return ['txt'];
                }

                public function run(Run $run): void
                {
                    foreach (file($run->source(), FILE_IGNORE_NEW_LINES) as $number => $line) {
                        match ($line) {
                            'bad' => $run->report->error('This is bad.', 'Line '.($number + 1)),
                            'odd' => $run->report->warning('This is odd.', 'Line '.($number + 1)),
                            'other worker' => ToolRun::query()->where('status', ToolRunStatus::Running)->increment('starts'),
                            'crash' => throw new RuntimeException('Password: secret'),
                            default => $run->report->item('Sections', $line, Section::factory()->create(['journal_id' => $run->journal->id, 'title' => ['en' => $line]])->id),
                        };
                        $run->progress($number + 1);
                    }
                }
            },
            new class extends Export
            {
                public function name(): string
                {
                    return 'numbers';
                }

                public function title(): string
                {
                    return 'Numbers';
                }

                public function options(Journal $journal, ?User $user): array
                {
                    return [Field::string('end')->default('.')->rules('max:3'), Field::boolean('withJournal')];
                }

                public function selects(): Selection
                {
                    return Selection::Submissions;
                }

                public function extension(): string
                {
                    return 'txt';
                }

                public function run(Run $run): void
                {
                    $ids = $run->selection()->reorder('submission_id')->pluck('submission_id');
                    file_put_contents($run->target(), $ids->implode(',').$run->option('end').($run->option('withJournal') ? $run->journal->path : ''));
                    $run->report->item('Articles', 'all');
                }
            },
        ];
    }
}

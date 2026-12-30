<?php

namespace Tests\Feature\ImportExport;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Enums\ToolRunStatus;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\Fields\Field;
use Pkp\Core\ImportExport\CommonSelection;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Import;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;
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

    public function permission(): ContextPermission
    {
        return ContextPermission::ManageSettings;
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
                            'plans' => $run->report->warning(DB::scalar('show plan_cache_mode')),
                            'crash' => throw new RuntimeException('Password: secret'),
                            default => $run->report->item('Sections', $line, Section::factory()->create(['journal_id' => $run->context->id, 'title' => ['en' => $line]])->id),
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
                    return CommonSelection::Submissions;
                }

                public function extension(): string
                {
                    return 'txt';
                }

                public function run(Run $run): void
                {
                    $ids = $run->selection()->reorder('submission_id')->pluck('submission_id');
                    file_put_contents($run->target(), $ids->implode(',').$run->option('end').($run->option('withJournal') ? $run->context->path : ''));
                    $run->report->item('Articles', 'all');
                }
            },
        ];
    }
}

<?php

namespace Pkp\Core\Testing;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Extensions\Contracts\ImportExportTool;
use Pkp\Core\ImportExport\CommonSelection;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Submission;

/** A tool for the tests of an application that has none of its own: writes the titles of the chosen submissions, one in each line. */
final class TitlesTool implements ImportExportTool
{
    public function name(): string
    {
        return 'titles';
    }

    public function title(): string
    {
        return 'Titles';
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
            new class extends Export
            {
                public function name(): string
                {
                    return 'export';
                }

                public function title(): string
                {
                    return 'Export';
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
                    /** @var Builder<Submission> $submissions */
                    $submissions = $run->selection();
                    $titles = $submissions->get()->map(fn (Submission $submission) => (string) $submission->currentPublication->title);
                    file_put_contents($run->target(), $titles->implode("\n"));
                    $run->report->item('Titles', 'all');
                }
            },
        ];
    }
}

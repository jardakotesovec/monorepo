<?php

namespace NativeXml\Export;

use App\ImportExport\Export;
use App\ImportExport\Run;
use App\ImportExport\Selection;
use App\Models\Issue;
use App\Models\Publication;

final class ExportIssues extends Export
{
    use WritesFile;

    public function __construct(private readonly IssueWriter $issues) {}

    public function name(): string
    {
        return 'issues';
    }

    public function title(): string
    {
        return __('plugins.importexport.native.exportIssues');
    }

    public function selects(): Selection
    {
        return Selection::Issues;
    }

    public function run(Run $run): void
    {
        $writer = $this->openFile($run);
        $total = Publication::query()->toBase()
            ->whereIn('issue_id', $run->selection()->reorder()->select('issue_id')->toBase())
            ->distinct()->count('submission_id');
        $done = 0;
        $writer->openRoot('issues');

        $run->selection()->reorder()->with(IssueWriter::RELATIONS)->lazyById(10, 'issue_id')
            ->each(function (Issue $issue) use ($run, $writer, $total, &$done) {
                $run->progress($done, $total);
                $this->issues->write($writer, $issue->setRelation('journal', $run->journal), function () use ($run, $total, &$done) {
                    $run->progress(++$done, $total);
                });
            });

        $writer->xml->close()->finish();
    }
}

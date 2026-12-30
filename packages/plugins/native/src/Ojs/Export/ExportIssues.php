<?php

namespace NativeXml\Ojs\Export;

use App\ImportExport\IssueSelection;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use NativeXml\Export\WritesFile;
use Pkp\Core\ImportExport\Export;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Models\Publication;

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
        return IssueSelection::Issues;
    }

    public function run(Run $run): void
    {
        $writer = $this->openFile($run);
        /** @var Builder<Issue> $issues */
        $issues = $run->selection()->reorder();
        $total = Publication::query()->toBase()
            ->whereIn('issue_id', $issues->clone()->select('issue_id')->toBase())
            ->distinct()->count('submission_id');
        $done = 0;
        $writer->openRoot('issues');

        $issues->with(IssueWriter::RELATIONS)->lazyById(10, 'issue_id')
            ->each(function (Issue $issue) use ($run, $writer, $total, &$done) {
                $run->progress($done, $total);
                $this->issues->write($writer, $issue->setRelation('context', $run->context), function () use ($run, $total, &$done) {
                    $run->progress(++$done, $total);
                });
            });

        $writer->xml->close()->finish();
    }
}

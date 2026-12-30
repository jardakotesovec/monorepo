<?php

namespace PubMed;

use App\ImportExport\IssueSelection;
use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Xml\XmlBuilder;

/** The articles of issues. */
final class ExportIssues extends WritesArticles
{
    public function name(): string
    {
        return 'issues';
    }

    public function title(): string
    {
        return __('plugins.importexport.pubmed.export.issues');
    }

    public function selects(): Selection
    {
        return IssueSelection::PublishedIssues;
    }

    protected function writeAll(Run $run, XmlBuilder $xml): bool
    {
        [$done, $hasArticles] = [0, false];

        foreach ($run->selection()->lazyById(100, 'issue_id') as $issue) {
            /** @var Issue $issue */
            $count = $this->write($run, $xml, fn (Builder $articles) => $articles->where('publications.issue_id', $issue->id)->orderBy('publications.seq')->orderBy('publication_id'));
            $hasArticles = $hasArticles || $count > 0;

            if ($count === 0) {
                $run->report->warning(__('plugins.importexport.pubmed.error.noArticlesInIssue'), $issue->identification());
            }

            $run->progress(++$done);
        }

        return $hasArticles;
    }
}

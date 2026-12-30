<?php

namespace PubMed;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\ImportExport\CommonSelection;
use Pkp\Core\ImportExport\Run;
use Pkp\Core\ImportExport\Selection;
use Pkp\Core\Xml\XmlBuilder;

final class ExportArticles extends WritesArticles
{
    public function name(): string
    {
        return 'articles';
    }

    public function title(): string
    {
        return __('plugins.importexport.pubmed.export.articles');
    }

    public function selects(): Selection
    {
        return CommonSelection::PublishedWorks;
    }

    protected function writeAll(Run $run, XmlBuilder $xml): bool
    {
        $done = 0;

        foreach ($run->selection()->select('submission_id')->toBase()->lazyById(50, 'submission_id')->pluck('submission_id')->chunk(50) as $ids) {
            $done += $this->write($run, $xml, fn (Builder $articles) => $articles->whereIn('publications.submission_id', $ids->all())->orderByDesc('publications.submission_id'));
            $run->progress($done);
        }

        return $done > 0;
    }
}

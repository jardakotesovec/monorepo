<?php

namespace PubMed;

use App\ImportExport\Run;
use App\ImportExport\Selection;
use App\Xml\XmlBuilder;
use Illuminate\Database\Eloquent\Builder;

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
        return Selection::PublishedArticles;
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

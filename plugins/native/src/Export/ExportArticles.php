<?php

namespace NativeXml\Export;

use App\ImportExport\Export;
use App\ImportExport\Run;
use App\ImportExport\Selection;
use App\Models\Submission;

final class ExportArticles extends Export
{
    use WritesFile;

    public function __construct(private readonly ArticleWriter $articles) {}

    public function name(): string
    {
        return 'articles';
    }

    public function title(): string
    {
        return __('plugins.importexport.native.exportSubmissions');
    }

    public function selects(): Selection
    {
        return Selection::Submissions;
    }

    public function run(Run $run): void
    {
        $writer = $this->openFile($run);
        $total = $run->selection()->reorder()->count();
        $writer->openRoot('articles');

        $run->selection()->reorder()->with(ArticleWriter::RELATIONS)->lazyById(10, 'submission_id')
            ->each(function (Submission $submission, int $done) use ($run, $writer, $total) {
                $this->articles->write($writer, $submission->setRelation('journal', $run->journal), null);
                $run->progress($done + 1, $total);
            });

        $writer->xml->close()->finish();
    }
}

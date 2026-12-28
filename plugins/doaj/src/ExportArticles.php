<?php

namespace Doaj;

use App\Fields\Field;
use App\ImportExport\Export;
use App\ImportExport\Run;
use App\ImportExport\Selection;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\User;
use App\Support\Html;
use App\Xml\XmlBuilder;

/** A file that people upload at DOAJ. */
final class ExportArticles extends Export
{
    public function name(): string
    {
        return 'articles';
    }

    public function title(): string
    {
        return __('plugins.importexport.doaj.export.articles');
    }

    public function extension(): string
    {
        return 'xml';
    }

    public function selects(): Selection
    {
        return Selection::PublishedArticles;
    }

    public function options(Journal $journal, ?User $user): array
    {
        return [Field::boolean('validate')->default(true)->label('plugins.importexport.common.validation')];
    }

    public function run(Run $run): void
    {
        $xml = XmlBuilder::toFile($run->target());
        $articles = new Articles($run->journal);
        $done = 0;

        Schema::file($xml, function () use ($run, $xml, $articles, &$done) {
            foreach ($run->selection()->with('currentPublication')->lazyById(100, 'submission_id') as $submission) {
                /** @var Submission $submission */
                $versions = $articles->all()->where('publications.submission_id', $submission->id)->with(Articles::RECORD)->orderBy('publication_id')->get();

                if ($versions->isEmpty()) {
                    $run->report->warning(__('plugins.importexport.doaj.error.noVersionOfRecord'), Html::text($submission->currentPublication->fullTitle()));
                }

                $versions->each(fn (Publication $version) => $this->write($version, $run, $xml));
                $run->progress(++$done);
            }
        });

        $xml->finish();
    }

    private function write(Publication $version, Run $run, XmlBuilder $xml): void
    {
        $record = new Record($version);
        $title = Html::text($version->fullTitle($version->submission->locale));

        foreach ($record->problems() ?: ($run->option('validate') ? Schema::errors($record) : []) as $error) {
            $run->option('validate') ? $run->report->error($error, $title) : $run->report->warning($error, $title);
        }

        $record->write($xml);
        $run->report->item(__('plugins.importexport.common.export.articles'), $title, $version->submission_id);
    }
}

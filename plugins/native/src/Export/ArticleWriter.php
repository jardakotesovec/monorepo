<?php

namespace NativeXml\Export;

use App\Enums\WorkflowStage;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\Submission;
use App\Support\Html;
use NativeXml\Format;

/** Writes an article: its files, then its versions. */
final readonly class ArticleWriter
{
    /** All that is written, so that every article takes the same number of queries. */
    public const array RELATIONS = [
        'currentPublication',
        'files.file', 'files.genre', 'files.uploader', 'files.revisions.file',
        'publications.contributors.affiliations', 'publications.contributors.roles',
        'publications.citations', 'publications.termRows', 'publications.section', 'publications.issue', 'publications.doi',
        'publications.galleys.doi',
    ];

    public function __construct(private FileWriter $files, private PublicationWriter $publications) {}

    /** @param Issue|null $issue the one in which it is written, if any */
    public function write(Writer $writer, Submission $submission, ?Issue $issue): void
    {
        $title = Html::text($submission->currentPublication?->fullTitle()) ?: (string) $submission->id;
        $place = __('plugins.importexport.native.article', ['title' => $title]);

        if (! $writer->mayHave($submission)) {
            $writer->report->warning(__('plugins.importexport.native.export.warning.reviewedAnonymously'), $place);

            return;
        }

        $writer->xml->open('article', [
            'locale' => $submission->locale,
            'date_submitted' => $submission->date_submitted?->format('Y-m-d'),
            'status' => $submission->status->value,
            'submission_progress' => $submission->submission_progress,
            'current_publication_id' => $submission->current_publication_id,
            'stage' => array_search($submission->stage_id === WorkflowStage::Done ? WorkflowStage::Production : $submission->stage_id, Format::STAGES, true),
        ]);
        $writer->identifiers($submission->id);
        $writer->pluginFields($submission);

        $files = $this->files->write($writer, $submission, $place);

        $submission->publications->sortBy('publication_id')
            ->each(fn (Publication $publication) => $this->publications->write($writer, $publication->setRelation('submission', $submission), $files, $issue, $place));

        $writer->xml->close();
        $writer->report->item(__('article.articles'), $title, $submission->id);
    }
}

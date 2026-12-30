<?php

namespace NativeXml\Export;

use Closure;
use NativeXml\Format;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Html;

/** Writes what a work has in every application: its files, then its versions. */
final readonly class SubmissionWriter
{
    /** For WorkWriter::relations(). */
    public const array RELATIONS = [
        'currentPublication',
        'files.file', 'files.genre', 'files.uploader', 'files.revisions.file',
        'publications.contributors.affiliations', 'publications.contributors.roles',
        'publications.citations', 'publications.termRows', 'publications.section', 'publications.doi',
    ];

    public function __construct(private FileWriter $files) {}

    /**
     * @param  string  $name  of the element
     * @param  Closure(Publication, list<int>, string): void  $writeVersion  gets a version, the ids of the files that were written, and
     *                                                                       what messages are about
     * @param  array<string, string|int|null>  $attributes  what else the element has in this application
     */
    public function write(Writer $writer, string $name, Submission $submission, Closure $writeVersion, array $attributes = []): void
    {
        $title = Html::text($submission->currentPublication?->fullTitle()) ?: (string) $submission->id;
        $place = __('plugins.importexport.native.work', ['title' => $title]);

        if (! $writer->mayHave($submission)) {
            $writer->report->warning(__('plugins.importexport.native.export.warning.reviewedAnonymously'), $place);

            return;
        }

        $writer->xml->open($name, [
            ...$attributes,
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
            ->each(fn (Publication $publication) => $writeVersion($publication->setRelation('submission', $submission), $files, $place));

        $writer->xml->close();
        $writer->report->item(__('common.publications'), $title, $submission->id);
    }
}

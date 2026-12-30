<?php

namespace NativeXml\Import;

use Closure;
use Illuminate\Support\Str;
use NativeXml\Format;
use Pkp\Core\Actions\Submissions\UpdateSubmissionStatus;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionImported;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Html;

/** Takes a work out of the file, with its files and all of its versions. */
final readonly class Submissions
{
    public function __construct(private UpdateSubmissionStatus $updateStatus, private ActivityLog $log) {}

    /**
     * @param  Closure(Element, Submission, SubmissionFiles): Publication  $takeVersion  as the application has it
     * @param  array<string, mixed>  $attributes  what else it has in this application
     */
    public function take(Element $element, Session $session, Closure $takeVersion, array $attributes = []): void
    {
        $title = $this->title($element);
        $session->place = __('plugins.importexport.native.work', ['title' => $title]);
        $session->reportUnknown($element);
        $session->identifiers->startNext();
        $versions = $element->all('publication');

        if ($versions === []) {
            $session->error('plugins.importexport.common.error.currentPublicationNullOrMissing');

            return;
        }

        $submission = $this->create($element, $attributes, $session);
        $session->pluginFields->take($element, $submission, $session);
        $files = app(SubmissionFiles::class, ['submission' => $submission, 'session' => $session]);
        $files->read($element->all('submission_file'));

        /** @var array<string, Publication> $byNumber */
        $byNumber = [];

        foreach ($versions as $position => $version) {
            $byNumber[$version->attribute('id') ?? "none-$position"] = $takeVersion($version, $submission, $files);
        }

        foreach ($versions as $position => $version) {
            if ($source = $byNumber[$version->attribute('source_publication_id') ?? ''] ?? null) {
                $byNumber[$version->attribute('id') ?? "none-$position"]->update(['source_publication_id' => $source->id]);
            }
        }

        $files->finish();
        $this->finish($submission, $session);
        $session->run->report->item(__('common.publications'), $title, $submission->id);
    }

    /** @param array<string, mixed> $attributes */
    private function create(Element $element, array $attributes, Session $session): Submission
    {
        // Up to 3.3 it was the number of the step, and 0 if there was nothing left to do.
        $progress = $element->attribute('submission_progress') ?? '';
        $progress = ctype_digit($progress) ? ((int) $progress === 0 ? '' : 'start') : Str::limit($progress, 50, '');
        $isDraft = $progress !== '';

        return $session->context->submissions()->create([
            ...$attributes,
            'locale' => $element->attribute('locale') ?? $session->context->primary_locale,
            'status' => (int) $element->attribute('status') === SubmissionStatus::Declined->value ? SubmissionStatus::Declined : SubmissionStatus::Queued,
            'stage_id' => $this->stage($element),
            'submission_progress' => $progress,
            // 3.6 gives 1970 for a draft.
            'date_submitted' => $isDraft ? null : $session->date($element->attribute('date_submitted')) ?? now(),
            'date_last_activity' => now(),
            'last_modified' => now(),
        ])->setRelation('context', $session->context);
    }

    private function stage(Element $element): WorkflowStage
    {
        $stage = Format::STAGES[$element->attribute('stage')] ?? null;

        return in_array($stage, WorkflowStage::configurable(), true) ? $stage : WorkflowStage::Production;
    }

    /** Status, stage and current version follow from the versions, as everywhere. Nobody is told, as nothing happened. */
    private function finish(Submission $submission, Session $session): void
    {
        $this->updateStatus->handle($submission);

        $isDone = $submission->publications()
            ->where('version_stage', VersionStage::final())
            ->where('status', PublicationStatus::Published)
            ->exists();

        if ($isDone) {
            $submission->update(['stage_id' => WorkflowStage::Done]);
        }

        $this->log->record($submission, SubmissionLogEvent::Imported, $session->actor);
        SubmissionImported::dispatch($submission, $session->actor);
    }

    /** For messages, so that people find it in the file. */
    private function title(Element $element): string
    {
        $versions = $element->all('publication');
        $title = array_last($versions)?->child('title')?->value();

        return $title === null ? __('plugins.importexport.native.line', ['line' => $element->line]) : Html::text($title);
    }
}

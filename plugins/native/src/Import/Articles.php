<?php

namespace NativeXml\Import;

use App\Actions\Submissions\UpdateSubmissionStatus;
use App\Activity\ActivityLog;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionLogEvent;
use App\Enums\SubmissionStatus;
use App\Enums\VersionStage;
use App\Enums\WorkflowStage;
use App\Events\SubmissionImported;
use App\ImportExport\Xml\Element;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\Submission;
use App\Rules\LocaleCode;
use App\Support\Html;
use Illuminate\Support\Str;
use NativeXml\Format;

/** Takes an article out of the file, with its files and all of its versions. */
final readonly class Articles
{
    public function __construct(
        private Publications $publications,
        private UpdateSubmissionStatus $updateStatus,
        private ActivityLog $log,
    ) {}

    /** @param Issue|null $around the issue in which it is written, if any */
    public function take(Element $element, ?Issue $around, Session $session): void
    {
        $title = $this->title($element);
        $session->place = __('plugins.importexport.native.article', ['title' => $title]);
        $session->reportUnknown($element);
        $session->identifiers->startNext();
        $versions = $element->all('publication');

        if ($versions === []) {
            $session->error('plugins.importexport.common.error.currentPublicationNullOrMissing');

            return;
        }

        $submission = $this->create($element, $session);
        $session->pluginFields->take($element, $submission, $session);
        $files = app(ArticleFiles::class, ['submission' => $submission, 'session' => $session]);
        $files->read($element->all('submission_file'));

        /** @var array<string, Publication> $byNumber */
        $byNumber = [];

        foreach ($versions as $position => $version) {
            $byNumber[$version->attribute('id') ?? "none-$position"] = $this->publications->take($version, $submission, $around, $files, $session);
        }

        foreach ($versions as $position => $version) {
            if ($source = $byNumber[$version->attribute('source_publication_id') ?? ''] ?? null) {
                $byNumber[$version->attribute('id') ?? "none-$position"]->update(['source_publication_id' => $source->id]);
            }
        }

        $files->finish();
        $this->finish($submission, $session);
        $session->run->report->item(__('article.articles'), $title, $submission->id);
    }

    private function create(Element $element, Session $session): Submission
    {
        $locale = $element->attribute('locale') ?? $session->journal->primary_locale;

        if (preg_match('/^'.LocaleCode::PATTERN.'$/D', $locale) !== 1) {
            $session->error('plugins.importexport.native.import.error.unknownLanguage', ['locale' => $locale]);
            $locale = $session->journal->primary_locale;
        }

        // Up to 3.3 it was the number of the step, and 0 if there was nothing left to do.
        $progress = $element->attribute('submission_progress') ?? '';
        $progress = ctype_digit($progress) ? ((int) $progress === 0 ? '' : 'start') : Str::limit($progress, 50, '');

        return $session->journal->submissions()->create([
            'locale' => $locale,
            'status' => (int) $element->attribute('status') === SubmissionStatus::Declined->value ? SubmissionStatus::Declined : SubmissionStatus::Queued,
            'stage_id' => Format::STAGES[$element->attribute('stage')] ?? WorkflowStage::Production,
            'submission_progress' => $progress,
            'date_submitted' => $session->date($element->attribute('date_submitted')) ?? ($progress === '' ? now() : null),
            'date_last_activity' => now(),
            'last_modified' => now(),
        ])->setRelation('journal', $session->journal);
    }

    /** Status, stage and current version follow from the versions, as everywhere. Nobody is told, as nothing happened. */
    private function finish(Submission $submission, Session $session): void
    {
        $this->updateStatus->handle($submission);

        $isDone = $submission->publications()
            ->where('version_stage', VersionStage::VersionOfRecord)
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

<?php

namespace App\Actions\Publications;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Submissions\UpdateCurrentPublication;
use App\Enums\IssueAssignment;
use App\Enums\PublicationStatus;
use App\Exceptions\StateConflict;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\User;
use App\Publications\CoverImages;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Changes the metadata of a version, and where it appears. */
final readonly class UpdatePublication
{
    use LocksSubmission;

    /** Everything else is an attribute of the publication. */
    private const array OTHERS = ['cover_image', 'category_ids', 'review_round_ids', 'version'];

    public function __construct(
        private CoverImages $covers,
        private MarkPublicationChanged $mark,
        private NumberVersion $number,
        private UpdateCurrentPublication $updateCurrent,
    ) {}

    /** @param array<string, mixed> $changes by attribute name, localized values are merged. Also those of OTHERS */
    public function handle(Publication $publication, array $changes, User $actor): void
    {
        DB::transaction(function () use ($publication, $changes, $actor) {
            // What is scheduled must not come to an issue that is being published. In the order of PublishIssue.
            if (array_key_exists('issue_id', $changes) || array_key_exists('issue_assignment', $changes)) {
                Issue::lockRow($changes['issue_id'] ?? $publication->issue_id);
            }

            // So that nothing slips in while somebody publishes.
            $submission = $this->lockVersions($publication);
            $publication->patch(Arr::except($changes, self::OTHERS));

            if (array_key_exists('cover_image', $changes)) {
                $this->covers->set($publication, $changes['cover_image'], $actor);
            }

            if ($publication->isDirty('url_path')) {
                $this->ensurePathIsFree($publication, $submission->journal);
            }

            if ($publication->isDirty('issue_id', 'issue_assignment')) {
                $publication->unsetRelation('issue');
                $this->ensureStatusFits($publication);
            }

            if ($publication->isDirty('issue_id')) {
                // Last in the table of contents.
                $publication->seq = $publication->issue_id === null ? 0 : 1 + (float) Publication::query()->where('issue_id', $publication->issue_id)->max('seq');
            }

            if (isset($changes['version'])) {
                $this->number->fill($publication, $submission, $changes['version']['stage'], $changes['version']['isMinor']);
            }

            $isChanged = $publication->isDirty();
            $isNumbered = $publication->isDirty(['version_stage', 'version_major', 'version_minor']);
            $publication->save();

            if ($isNumbered) {
                $this->updateCurrent->handle($submission);
            }

            if (isset($changes['category_ids']) && array_filter($publication->categories()->sync($changes['category_ids']))) {
                $isChanged = true;
            }

            if (isset($changes['review_round_ids'])) {
                $submission->reviewRounds()->where('publication_id', $publication->id)
                    ->whereKeyNot($changes['review_round_ids'])->update(['publication_id' => null]);
                $submission->reviewRounds()->whereKey($changes['review_round_ids'])->update(['publication_id' => $publication->id]);
            }

            if ($isChanged) {
                $this->mark->handle($publication, $actor);
            }
        });
    }

    /** All versions of an article can have the same path. */
    private function ensurePathIsFree(Publication $publication, Journal $journal): void
    {
        if (blank($publication->url_path)) {
            $publication->url_path = null;

            return;
        }

        // There is no unique index, so one after the other.
        Journal::lockRow($journal->id);

        $isTaken = Publication::query()
            ->where('url_path', $publication->url_path)
            ->where('submission_id', '<>', $publication->submission_id)
            ->whereRelation('submission', 'context_id', $journal->id)
            ->exists();

        if ($isTaken) {
            throw ValidationException::withMessages(['urlPath' => __('publication.urlPath.duplicate')]);
        }
    }

    /** What is scheduled has to wait for an issue, and what is online cannot begin to. */
    private function ensureStatusFits(Publication $publication): void
    {
        $waits = $publication->issue_assignment === IssueAssignment::WithIssue && $publication->issueAssignment() !== IssueAssignment::PublishedIssue;

        if (($publication->status === PublicationStatus::Scheduled && $publication->issueAssignment() !== IssueAssignment::WithIssue)
            || ($publication->isPublished() && $waits)) {
            throw new StateConflict('unpublish_first', __('editor.submission.workflowDecision.published'));
        }
    }
}

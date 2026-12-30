<?php

namespace Pkp\Core\Activity;

use Illuminate\Support\Collection;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Takes the names of reviewers out of the history of a submission, for editors
 * who are its authors: from what is about a review, and from whatever else a
 * reviewer did, e.g. in a discussion. Reviewers of open reviews keep their names.
 * If it is not certain whose review an entry is about, the name is hidden.
 */
final readonly class ReviewerAnonymity
{
    /** @var Collection<int, ReviewAssignment> */
    private Collection $reviews;

    /** @var Collection<int, int> user ids of those who work on it for the context */
    private Collection $editors;

    public function __construct(Submission $submission)
    {
        $this->reviews = $submission->reviewAssignments()->get(['review_id', 'submission_id', 'reviewer_id', 'review_method'])->keyBy('review_id');
        $this->editors = $submission->stageAssignments()
            ->whereHas('userGroup', fn ($groups) => $groups->where('role_id', '!=', Role::Author))
            ->pluck('user_id');
    }

    /** Changes the entry for showing it. Do not save it afterwards. */
    public function hideReviewer(EventLogEntry $entry): EventLogEntry
    {
        $isAttachment = $entry->file_stage === FileStage::ReviewAttachment;
        $isByReviewer = $this->reviews->whereIn('reviewer_id', array_filter([$entry->user_id, $entry->impersonated_user_id]))->isNotEmpty();
        $concernsReviewer = $isAttachment
            || $isByReviewer
            || filled($entry->reviewer_name)
            || $entry->event_type === null
            || ($entry->event_type instanceof SubmissionLogEvent && $entry->event_type->concernsReviewer());

        if (! $concernsReviewer || $this->isOpen($entry)) {
            return $entry;
        }

        $anonymous = __('editor.review.anonymousReviewer');

        foreach (['reviewer_name', 'recipient_name', ...($isAttachment || $isByReviewer ? ['username'] : [])] as $field) {
            if (filled($entry->getAttribute($field))) {
                $entry->setAttribute($field, $anonymous);
            }
        }

        if ($isAttachment || $isByReviewer) {
            $entry->setAttribute('filename', null);
        }

        // A finished text cannot be taken apart.
        if ($entry->is_translated) {
            $entry->fill(['message' => 'submission.event.general.defaultEvent', 'is_translated' => false]);
        }

        // The reviews of a round that was cancelled are gone, and nothing tells whose they were.
        $isGone = $isAttachment || ! $this->reviews->has($entry->review_assignment_id ?? 0);

        foreach (['user', 'impersonatedUser'] as $name) {
            $person = $entry->getRelation($name);

            if ($person && ($this->reviews->contains('reviewer_id', $person->id) || ($isGone && ! $this->editors->contains($person->id)))) {
                $entry->setRelation($name, new User(['given_name' => [app()->getLocale() => $anonymous]]));
            }
        }

        return $entry;
    }

    /** Is the review open, or if the entry does not name it, every review of the person who did this? */
    private function isOpen(EventLogEntry $entry): bool
    {
        $reviews = $entry->review_assignment_id === null
            ? $this->reviews->where('reviewer_id', $entry->impersonated_user_id ?? $entry->user_id)
            : $this->reviews->only([$entry->review_assignment_id]);

        return $reviews->isNotEmpty()
            && $reviews->every(fn (ReviewAssignment $review) => ! $review->review_method->hidesReviewer());
    }
}

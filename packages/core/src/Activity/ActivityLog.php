<?php

namespace Pkp\Core\Activity;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/**
 * Writes the history of submissions, their files and tasks.
 *
 *     $log->record($submission, SubmissionLogEvent::DecisionEmailSent, $editor, ['subject' => $letter->subject]);
 *     $log->recordReview($review, SubmissionLogEvent::ReviewerAssigned, $editor);
 *
 * Call it in the action itself, not in a queued listener: only the request
 * knows whether somebody is working as another user.
 */
final readonly class ActivityLog
{
    public function __construct(private Impersonation $impersonation) {}

    /**
     * @param  User|null  $actor  null if the system did it
     * @param  array<string, mixed>  $data  fields of EventLogEntry: the parameters of the message. Always give
     *                                      review_assignment_id if it is about a review, anonymity depends on it.
     * @param  string|null  $message  translation key, if the usual one of the event does not fit
     */
    public function record(
        Submission|SubmissionFile|EditorialTask|ReviewAssignment|ReviewComment $about,
        LogEvent $event,
        ?User $actor,
        array $data = [],
        ?string $message = null,
    ): EventLogEntry {
        $impersonatorId = $actor === null ? null : $this->impersonation->impersonatorId();

        $entry = EventLogEntry::create([
            'assoc_type' => $about->getMorphClass(),
            'assoc_id' => $about->getKey(),
            'user_id' => $impersonatorId ?? $actor?->id,
            'impersonated_user_id' => $impersonatorId === null ? null : $actor->id,
            'event_type' => $event,
            'message' => $message ?? $event->message(),
            ...$data,
        ]);

        if ($about instanceof Submission) {
            // Only this column, and without `last_modified`: nobody changed the submission. At the end, because two uploads
            // at once would wait for each other: on MySQL the new rows of both hold the submission.
            DB::afterCommit(fn () => Submission::query()->whereKey($about->id)->toBase()->update(['date_last_activity' => $entry->date_logged]));
        }

        return $entry;
    }

    /** What happened to a file belongs to the history of the file and of the submission. */
    public function recordFile(SubmissionFile $file, SubmissionLogEvent $event, ?User $actor): void
    {
        $data = [
            'submission_id' => $file->submission_id,
            'submission_file_id' => $file->id,
            'source_submission_file_id' => $file->source_submission_file_id,
            'file_id' => $file->file_id,
            'file_stage' => $file->file_stage,
            'filename' => $file->name,
            'username' => $actor?->username,
        ];

        $this->record($file, $event, $actor, $data);
        $this->record($file->submission, $event, $actor, $data);
    }

    /**
     * What happened to a review belongs to the history of the submission.
     *
     * @param  array<string, mixed>  $data  more than which review it is
     */
    public function recordReview(ReviewAssignment $review, SubmissionLogEvent $event, ?User $actor, array $data = [], ?string $message = null): void
    {
        $this->record($review->submission, $event, $actor, [
            'reviewer_name' => $review->reviewer->name(),
            'review_assignment_id' => $review->id,
            'submission_id' => $review->submission_id,
            'stage_id' => $review->stage_id,
            'round' => $review->round,
            ...$data,
        ], $message);
    }

    public function recordParticipant(StageAssignment $participant, SubmissionLogEvent $event, ?User $actor): void
    {
        $this->record($participant->submission, $event, $actor, [
            'username' => $participant->user->username,
            'user_full_name' => [app()->getLocale() => $participant->user->name()],
            'user_group_name' => $participant->userGroup->name,
        ]);
    }
}

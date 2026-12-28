<?php

namespace App\Listeners;

use App\Actions\Review\UpdateReviewRoundStatus;
use App\Enums\EmailLogEvent;
use App\Enums\FileStage;
use App\Enums\NotificationType;
use App\Enums\ReviewRoundStatus;
use App\Enums\WorkflowStage;
use App\Events\SubmissionFileAdded;
use App\Events\SubmissionFileDeleted;
use App\Events\SubmissionFileRevised;
use App\Mail\Submissions\RevisedVersionUploaded;
use App\Models\EmailLogEntry;
use App\Models\Submission;
use App\Models\SubmissionFile;
use App\Models\User;
use App\Notifications\Notifier;
use App\Review\ReviewEditors;
use App\Submissions\AssignedAuthors;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/** What follows when the authors send a revised version, or take it back. */
final readonly class FollowRevisions
{
    private const array REQUESTS = [
        NotificationType::DecisionRequestRevisions, NotificationType::DecisionRequestResubmission, NotificationType::RevisionsPending,
    ];

    public function __construct(private UpdateReviewRoundStatus $updateRound, private Notifier $notifier) {}

    public function handleSubmissionFileAdded(SubmissionFileAdded $event): void
    {
        $this->received($event->file, $event->actor);
    }

    public function handleSubmissionFileRevised(SubmissionFileRevised $event): void
    {
        $this->received($event->file, $event->actor);
    }

    public function handleSubmissionFileDeleted(SubmissionFileDeleted $event): void
    {
        if ($event->file->file_stage !== FileStage::ReviewRevision) {
            return;
        }

        $submission = $event->file->submission;

        if ($request = $this->update($submission)?->request()) {
            $this->notifier->send($request, $submission->journal, AssignedAuthors::of($submission, WorkflowStage::Review), $submission);
        }
    }

    private function received(SubmissionFile $file, ?User $actor): void
    {
        if ($file->file_stage !== FileStage::ReviewRevision) {
            return;
        }

        $submission = $file->submission;
        $status = $this->update($submission);

        if (in_array($status, [ReviewRoundStatus::RevisionsSubmitted, ReviewRoundStatus::ResubmissionSubmitted], true)) {
            $this->notifier->clear($submission, self::REQUESTS);
        }

        if ($actor?->accessTo($submission)->isAuthor(WorkflowStage::Review)) {
            $this->editorsToTell($submission)->each(fn (User $editor) => Mail::to($editor)->send(new RevisedVersionUploaded($submission, $actor)));
        }
    }

    /**
     * Authors often send several files, one after the other. Within a day only those editors hear of the next one
     * who have come back since they were told of the last one.
     *
     * @return Collection<int, User>
     */
    private function editorsToTell(Submission $submission): Collection
    {
        $lastNotice = EmailLogEntry::query()
            ->whereMorphedTo('owner', $submission)
            ->where('event_type', EmailLogEvent::RevisedVersionNotice)
            ->where('date_sent', '>', now()->subDay())
            ->latest('date_sent')
            ->first();

        return ReviewEditors::of($submission)
            ->filter(fn (User $editor) => $lastNotice === null || $editor->date_last_login > $lastNotice->date_sent);
    }

    private function update(Submission $submission): ?ReviewRoundStatus
    {
        $round = $submission->currentReviewRound()->first();

        if ($round) {
            $this->updateRound->handle($round);
        }

        return $round?->status;
    }
}

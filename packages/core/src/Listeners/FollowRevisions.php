<?php

namespace Pkp\Core\Listeners;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Actions\Review\UpdateReviewRoundStatus;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionFileAdded;
use Pkp\Core\Events\SubmissionFileDeleted;
use Pkp\Core\Events\SubmissionFileRevised;
use Pkp\Core\Mail\Submissions\RevisedVersionUploaded;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Review\ReviewEditors;
use Pkp\Core\Submissions\AssignedAuthors;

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
        if (! $event->file->file_stage->isRevision()) {
            return;
        }

        $submission = $event->file->submission;

        if ($request = $this->update($submission)?->request()) {
            $this->notifier->send($request, $submission->context, AssignedAuthors::of($submission, $event->file->file_stage->workflowStage()), $submission);
        }
    }

    private function received(SubmissionFile $file, ?User $actor): void
    {
        if (! $file->file_stage->isRevision()) {
            return;
        }

        $submission = $file->submission;
        $status = $this->update($submission);

        if (in_array($status, [ReviewRoundStatus::RevisionsSubmitted, ReviewRoundStatus::ResubmissionSubmitted], true)) {
            $this->notifier->clear($submission, self::REQUESTS);
        }

        if ($actor?->accessTo($submission)->isAuthor($file->file_stage->workflowStage())) {
            $this->editorsToTell($submission, $file->file_stage->workflowStage())->each(fn (User $editor) => Mail::to($editor)->send(new RevisedVersionUploaded($submission, $actor)));
        }
    }

    /**
     * Authors often send several files, one after the other. Within a day only those editors hear of the next one
     * who have come back since they were told of the last one.
     *
     * @return Collection<int, User>
     */
    private function editorsToTell(Submission $submission, WorkflowStage $stage): Collection
    {
        $lastNotice = EmailLogEntry::query()
            ->whereMorphedTo('owner', $submission)
            ->where('event_type', EmailLogEvent::RevisedVersionNotice)
            ->where('date_sent', '>', now()->subDay())
            ->latest('date_sent')
            ->first();

        return ReviewEditors::of($submission, $stage)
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

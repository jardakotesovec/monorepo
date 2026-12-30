<?php

namespace Pkp\Core\Actions\Submissions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Traits\Localizable;
use Pkp\Core\Enums\EditorialView;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\News\EditorialReminder;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Queries\EditorialSubmissions;
use Pkp\Core\Review\ReviewRoundProgress;

/** Tells the editors which of their submissions wait for them. */
final class SendEditorialReminders
{
    use Localizable;

    /** So many are named. The email says how many there are. */
    private const int LONGEST_LIST = 20;

    /** Without any activity in copyediting and production. */
    private const int DAYS_INACTIVE = 30;

    /** States of the review that wait for an editor or a reviewer, not for the authors. */
    private const array OUTSTANDING = [
        ReviewRoundStatus::PendingReviewers, ReviewRoundStatus::PendingReviews, ReviewRoundStatus::ReviewsReady,
        ReviewRoundStatus::ReviewsCompleted, ReviewRoundStatus::ReviewsOverdue, ReviewRoundStatus::RevisionsSubmitted,
        ReviewRoundStatus::ResubmissionSubmitted, ReviewRoundStatus::PendingRecommendations,
        ReviewRoundStatus::RecommendationsReady, ReviewRoundStatus::RecommendationsCompleted, ReviewRoundStatus::ReturnedToReview,
    ];

    public function __construct(private readonly Notifier $notifier, private readonly ReviewRoundProgress $progress) {}

    public function handle(): void
    {
        Context::query()->where('enabled', 1)->get()->each(fn (Context $context) => $this->editors($context)
            ->eachById(fn (User $editor) => $this->remind($editor, $context), 100, 'user_id'));
    }

    private function remind(User $editor, Context $context): void
    {
        $submissions = new EditorialSubmissions($editor, $context)->of(EditorialView::Assigned)
            ->where('submission_progress', '')
            ->with('currentReviewRound')
            ->orderBy('submission_id')
            ->get()
            ->each->setRelation('context', $context);

        $waiting = $this->withLocale($editor->preferredLocale() ?? $context->primary_locale, fn () => $this->waiting($submissions->all()));

        if ($waiting !== []) {
            $this->notifier->send(NotificationType::EditorialReminder, $context, [$editor],
                mail: fn () => new EditorialReminder($context, $submissions->count(), $waiting));
        }
    }

    /**
     * @param  array<int, Submission>  $submissions
     * @return list<array{submission: Submission, task: string}>
     */
    private function waiting(array $submissions): array
    {
        $rounds = $this->progress->ofAll(array_filter(array_map(
            fn (Submission $submission) => $submission->stage_id->isReview() ? $submission->currentReviewRound : null,
            $submissions,
        )));
        $waiting = [];

        foreach ($submissions as $submission) {
            $task = match ($submission->stage_id) {
                WorkflowStage::Submission => __('editor.submission.status.waitingInitialReview'),
                WorkflowStage::InternalReview, WorkflowStage::Review => $this->reviewTask($submission->currentReviewRound, $rounds),
                default => $submission->date_last_activity < today()->subDays(self::DAYS_INACTIVE)
                    ? __('editor.submission.status.inactiveDaysInStage', ['days' => self::DAYS_INACTIVE, 'stage' => $submission->stage_id->label()])
                    : null,
            };

            if ($task !== null) {
                $waiting[] = ['submission' => $submission, 'task' => $task];
            }
        }

        return array_slice($waiting, 0, self::LONGEST_LIST);
    }

    /** @param array<int, ReviewRoundStatus> $states by id of the round */
    private function reviewTask(?ReviewRound $round, array $states): ?string
    {
        $status = $round ? $states[$round->id] : null;

        return in_array($status, self::OUTSTANDING, true) ? __($status->label()) : null;
    }

    /** @return Builder<User> */
    private function editors(Context $context): Builder
    {
        return User::query()->inRole($context, ...Role::deciding());
    }
}

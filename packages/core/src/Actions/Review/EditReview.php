<?php

namespace Pkp\Core\Actions\Review;

use Illuminate\Support\Arr;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\ReviewAssignmentChanged;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\User;
use Pkp\Core\Review\CompetingInterests;
use Pkp\Core\Review\ReviewAction;
use Pkp\Core\Review\ReviewContent;
use Pkp\Core\Support\Localized;

/**
 * An editor corrects a review. One that was not handed in yet is handed in with
 * it, e.g. because the reviewer sent it by email.
 *
 * What it said before stays in the history of the submission.
 */
final readonly class EditReview
{
    public function __construct(private ChangeReview $change, private SubmitReview $submit, private ActivityLog $log) {}

    public function handle(ReviewAssignment $review, ReviewContent $content, User $editor): void
    {
        $this->change->handle($review, ReviewAction::EditReview, function () use ($review, $content, $editor) {
            $before = ReviewContent::of($review->load('comments', 'formResponses'));
            $content->writeTo($review);
            $after = ReviewContent::of($review->load('comments', 'formResponses'));

            $isSubmission = $review->date_completed === null;

            if ($this->logChanges($review, $before, $after, $editor) || $isSubmission) {
                $review->last_modified_by_id = $editor->id;
            }

            $review->save();

            if ($isSubmission) {
                $this->submit->finish($review, $editor);
            }

            ReviewAssignmentChanged::dispatch($review, $editor);
        });
    }

    private function logChanges(ReviewAssignment $review, ReviewContent $before, ReviewContent $after, User $editor): bool
    {
        $changes = 0;
        $record = function (SubmissionLogEvent $event, array $data, ?ReviewComment $about = null) use ($review, $editor, &$changes) {
            $changes++;
            $this->log->record($about ?? $review, $event, $editor, [
                ...$data,
                'review_assignment_id' => $review->id,
                'submission_id' => $review->submission_id,
            ]);
        };

        foreach (['forAuthor', 'forEditor'] as $for) {
            if (($before->comments[$for] ?? '') !== ($after->comments[$for] ?? '')) {
                $record(SubmissionLogEvent::ReviewCommentsModified, [
                    'reviewer_comments_old' => $before->comments[$for],
                    'reviewer_comments_new' => $after->comments[$for],
                ], ReviewContent::comment($review, $for === 'forAuthor'));
            }
        }

        if ($before->recommendation !== $after->recommendation) {
            $record(SubmissionLogEvent::ReviewRecommendationModified, [
                'reviewer_recommendation_old_id' => $before->recommendation[0],
                'reviewer_recommendation_new_id' => $after->recommendation[0],
            ]);
        }

        if ($before->interests != $after->interests) {
            $record(SubmissionLogEvent::ReviewCompetingInterestsModified, [
                'reviewer_old_competing_interests' => $this->describeInterests($before->interests),
                'reviewer_new_competing_interests' => $this->describeInterests($after->interests),
            ]);
        }

        if ($before->answers != $after->answers) {
            $record(SubmissionLogEvent::ReviewFormResponseModified, [
                'review_form_response_old' => $this->describeAnswers($review, $before->answers),
                'review_form_response_new' => $this->describeAnswers($review, $after->answers),
            ]);
        }

        return $changes > 0;
    }

    private function describeInterests(?CompetingInterests $interests): string
    {
        return match (true) {
            // The reviewer was not asked, or has not answered.
            $interests === null => '',
            blank($interests->text) => __('submission.event.review.competingInterestsWithNoDeclaration', ['competingInterests' => '']),
            default => __('submission.event.review.competingInterestsWithDeclaration', ['competingInterests' => $interests->text]),
        };
    }

    /**
     * With the questions and options as they are now: the form may be gone when somebody reads it.
     *
     * @param  array<int, string|int|list<int>|null>  $answers
     * @return array<int, array<string, mixed>> by id of the question
     */
    private function describeAnswers(ReviewAssignment $review, array $answers): array
    {
        return $review->reviewForm->elements->filter(fn (ReviewFormElement $element) => array_key_exists($element->id, $answers))
            ->mapWithKeys(fn (ReviewFormElement $element) => [$element->id => [
                'question' => (string) $element->question,
                'answer' => $answers[$element->id],
                'elementType' => $element->element_type->value,
                ...$element->element_type->hasOptions() ? [
                    'possibleResponses' => array_map(fn (array $texts) => (string) new Localized($texts), $element->options()),
                    'selectedResponses' => Arr::wrap($answers[$element->id]),
                ] : [],
            ]])->all();
    }
}

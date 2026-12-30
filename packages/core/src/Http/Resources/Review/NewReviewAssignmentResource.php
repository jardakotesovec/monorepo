<?php

namespace Pkp\Core\Http\Resources\Review;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Http\Resources\SubmissionFileResource;
use Pkp\Core\Mail\Reviews\ReviewRequest;
use Pkp\Core\Mail\Reviews\ReviewRequestForNewRound;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Review\ReviewDefaults;

/**
 * What an editor starts with who asks somebody to review, and what can be
 * chosen. Needs `files` as SubmissionFileQuery loads them, and of the context
 * the active `reviewForms` and the `userGroups` of reviewers.
 *
 * @mixin ReviewRound
 */
final class NewReviewAssignmentResource extends Resource
{
    /** Filled in when the email is sent: the dates and the method, which also decides about the names of the authors. */
    private const array DECIDED_LATER = ['responseDueDate', 'reviewDueDate', 'reviewMethod', 'authors', 'authorsShort'];

    /** @param User|null $reviewer the email can only be shown for somebody */
    public function __construct(ReviewRound $round, private readonly ?User $reviewer)
    {
        parent::__construct($round);
    }

    public function toArray(Request $request): array
    {
        $context = $this->submission->context;
        $defaults = ReviewDefaults::for($this->submission);

        return [
            'responseDueDate' => $defaults['date_response_due']->toDateString(),
            'dueDate' => $defaults['date_due']->toDateString(),
            'reviewMethod' => $this->enum($defaults['review_method']),
            'isReviewPubliclyVisible' => $defaults['is_review_publicly_visible'],
            'reviewFormId' => $defaults['review_form_id'],
            'reviewForms' => $context->reviewForms->map(fn (ReviewForm $form) => ['id' => $form->id, 'title' => $form->title]),
            'files' => SubmissionFileResource::collection($this->files),
            // The roles that a new reviewer can get.
            'userGroups' => $context->userGroups->map(fn (UserGroup $group) => ['id' => $group->id, 'name' => $group->name]),
            'letter' => $this->reviewer ? LetterDraft::of($this->mail($defaults), $this->reviewer, $request->user(), $context, self::DECIDED_LATER) : null,
        ];
    }

    /** @param array<string, mixed> $defaults */
    private function mail(array $defaults): ReviewRequest|ReviewRequestForNewRound
    {
        $review = new ReviewAssignment([...$defaults, 'date_assigned' => now(), 'round' => $this->round])
            ->setRelations(['submission' => $this->submission, 'reviewer' => $this->reviewer, 'recommendation' => null]);

        return $this->round === 1 ? new ReviewRequest($review) : new ReviewRequestForNewRound($review);
    }
}

<?php

namespace Pkp\Core\Mail\Decisions;

use Illuminate\Support\HtmlString;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\ReviewAssignment;

/** What the reviewers of the round wrote for the authors. */
trait ReviewerComments
{
    abstract protected function reviewRoundId(): ?int;

    /** Only what an editor has confirmed, and not all that was handed in. */
    protected function onlyConfirmedReviews(): bool
    {
        return false;
    }

    #[Variable('emailTemplate.variable.allReviewersComments')]
    public function allReviewerComments(): HtmlString
    {
        $reviews = ReviewAssignment::query()->active()
            ->where('review_round_id', $this->reviewRoundId())
            ->whereNotNull('date_completed')
            ->when($this->onlyConfirmedReviews(), fn ($query) => $query->confirmedByEditor())
            ->with(['reviewer', 'recommendation', 'formResponses.element', 'comments' => fn ($comments) => $comments->forAuthor()->orderBy('comment_id')])
            ->orderBy('review_id')
            ->get();

        return new HtmlString(view('mail.reviewer-comments', ['reviews' => $reviews])->render());
    }
}

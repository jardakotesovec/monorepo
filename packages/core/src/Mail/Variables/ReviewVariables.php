<?php

namespace Pkp\Core\Mail\Variables;

use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Routing\Page;

final class ReviewVariables extends Variables
{
    public function __construct(private readonly ReviewAssignment $review)
    {
        parent::__construct($review->loadMissing('submission.context')->submission->context);
    }

    #[Variable('emailTemplate.variable.review.name')]
    public function reviewerName(): string
    {
        return $this->review->loadMissing('reviewer')->reviewer->name();
    }

    #[Variable('emailTemplate.variable.recipient.reviewAssignmentUrl')]
    public function reviewAssignmentUrl(): string
    {
        return Page::review($this->review->submission->context, $this->review);
    }

    #[Variable('emailTemplate.variable.recipient.responseDueDate')]
    public function responseDueDate(): ?string
    {
        return $this->shortDate($this->review->date_response_due);
    }

    #[Variable('emailTemplate.variable.recipient.reviewDueDate')]
    public function reviewDueDate(): ?string
    {
        return $this->shortDate($this->review->date_due);
    }

    #[Variable('emailTemplate.variable.review.assignedDate')]
    public function reviewAssignedDate(): ?string
    {
        return $this->shortDate($this->review->date_assigned);
    }

    #[Variable('emailTemplate.variable.review.method')]
    public function reviewMethod(): string
    {
        return match ($this->review->review_method) {
            ReviewMethod::Open => __('editor.submissionReview.open'),
            ReviewMethod::Anonymous => __('editor.submissionReview.anonymous'),
            ReviewMethod::DoubleAnonymous => __('editor.submissionReview.doubleAnonymous'),
        };
    }

    #[Variable('emailTemplate.variable.review.recommendation')]
    public function reviewRecommendation(): string
    {
        return (string) $this->review->loadMissing('recommendation')->recommendation?->title ?: __('common.none');
    }

    #[Variable('emailTemplate.variable.review.round')]
    public function reviewRound(): string
    {
        return __('common.reviewRoundNumber', ['round' => $this->review->round]);
    }
}

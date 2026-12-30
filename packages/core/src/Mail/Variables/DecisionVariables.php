<?php

namespace Pkp\Core\Mail\Variables;

use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Decision;

final class DecisionVariables extends Variables
{
    public function __construct(private readonly Decision $made)
    {
        parent::__construct($made->loadMissing('submission.context')->submission->context);
    }

    #[Variable('emailTemplate.variable.decision.name')]
    public function decision(): string
    {
        return $this->made->rules()->label($this->made->submission);
    }

    #[Variable('emailTemplate.variable.decision.description')]
    public function decisionDescription(): string
    {
        return $this->made->rules()->description();
    }

    #[Variable('emailTemplate.variable.decision.stage')]
    public function decisionStage(): string
    {
        return match ($this->made->stage_id) {
            WorkflowStage::Submission => __('submission.submission'),
            WorkflowStage::InternalReview => __('workflow.review.internalReview'),
            WorkflowStage::Review => __('workflow.review.externalReview'),
            WorkflowStage::Copyediting => __('submission.copyediting'),
            WorkflowStage::Production, WorkflowStage::Done => __('submission.production'),
            null => '',
        };
    }

    #[Variable('emailTemplate.variable.decision.round')]
    public function decisionReviewRound(): string
    {
        return (string) $this->made->round;
    }
}

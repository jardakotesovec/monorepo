<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\DecisionVariables;
use Pkp\Core\Mail\Variables\SubmissionVariables;
use Pkp\Core\Models\Decision;

abstract class DecisionMail extends SubmissionMail
{
    protected const array SOURCES = [ContextVariables::class, SubmissionVariables::class, DecisionVariables::class];

    public function __construct(protected readonly Decision $decision)
    {
        parent::__construct($decision->loadMissing('submission')->submission, new DecisionVariables($decision));
    }

    protected function reviewRoundId(): ?int
    {
        return $this->decision->review_round_id;
    }
}

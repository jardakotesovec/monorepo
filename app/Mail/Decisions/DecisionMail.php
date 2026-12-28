<?php

namespace App\Mail\Decisions;

use App\Mail\Submissions\SubmissionMail;
use App\Mail\Variables\DecisionVariables;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\SubmissionVariables;
use App\Models\Decision;

abstract class DecisionMail extends SubmissionMail
{
    protected const array SOURCES = [JournalVariables::class, SubmissionVariables::class, DecisionVariables::class];

    public function __construct(protected readonly Decision $decision)
    {
        parent::__construct($decision->loadMissing('submission')->submission, new DecisionVariables($decision));
    }

    protected function reviewRoundId(): ?int
    {
        return $this->decision->review_round_id;
    }
}

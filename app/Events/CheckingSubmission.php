<?php

namespace App\Events;

use App\Models\Submission;
use App\Publications\ProblemList;
use Illuminate\Foundation\Events\Dispatchable;

/** Somebody wants to know whether a draft can be submitted. A plugin can object: $event->problems->add('keywords', '…'). */
final readonly class CheckingSubmission
{
    use Dispatchable;

    public function __construct(public Submission $submission, public ProblemList $problems) {}
}

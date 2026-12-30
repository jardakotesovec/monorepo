<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Submission;
use Pkp\Core\Publications\ProblemList;

/** Somebody wants to know whether a draft can be submitted. A plugin can object: $event->problems->add('keywords', '…'). */
final readonly class CheckingSubmission
{
    use Dispatchable;

    public function __construct(public Submission $submission, public ProblemList $problems) {}
}

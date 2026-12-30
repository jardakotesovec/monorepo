<?php

namespace Pkp\Core\Decisions;

use Pkp\Core\Models\Submission;
use Pkp\Core\Payments\Price;

/** What authors pay for being published. Here it costs nothing. An application with a fee binds a class of its own in its TopicServiceProvider, and hears in DecisionRecorded what the editor wants. */
readonly class AuthorFee
{
    /** Null if there is nothing (more) to pay. */
    public function dueFor(Submission $submission): ?Price
    {
        return null;
    }
}

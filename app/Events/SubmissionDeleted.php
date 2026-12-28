<?php

namespace App\Events;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A submission is gone with everything that belonged to it. The model has the
 * last values. It cannot be loaded again, so it goes to queued listeners as it is.
 */
final readonly class SubmissionDeleted
{
    use Dispatchable;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Submission $submission, public ?User $actor) {}
}

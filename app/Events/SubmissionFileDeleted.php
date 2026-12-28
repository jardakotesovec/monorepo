<?php

namespace App\Events;

use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A file of a submission was deleted. The model has the last values. It cannot
 * be loaded again, so it goes to queued listeners as it is.
 */
final readonly class SubmissionFileDeleted
{
    use Dispatchable;

    /** @param User|null $actor null if the system did it */
    public function __construct(public SubmissionFile $file, public ?User $actor) {}
}

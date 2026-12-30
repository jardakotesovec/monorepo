<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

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

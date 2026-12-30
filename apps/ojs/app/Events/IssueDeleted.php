<?php

namespace App\Events;

use App\Models\Issue;
use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\User;

/**
 * An issue is gone. Its articles were taken out of it before. The model has the
 * last values. It cannot be loaded again, so it goes to queued listeners as it is.
 */
final readonly class IssueDeleted
{
    use Dispatchable;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Issue $issue, public ?User $actor) {}
}

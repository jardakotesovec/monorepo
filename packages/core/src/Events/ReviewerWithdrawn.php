<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;

/** Somebody does not review a submission any more because an editor says so. The review is cancelled, or deleted: see `exists`. */
final readonly class ReviewerWithdrawn
{
    use Dispatchable;

    /** @param User|null $actor null if the system did it */
    public function __construct(public ReviewAssignment $review, public ?User $actor) {}
}

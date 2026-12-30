<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;

/** Somebody was asked to review a submission, for the first time or again. */
final readonly class ReviewerAssigned
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public ReviewAssignment $review, public ?User $actor) {}
}

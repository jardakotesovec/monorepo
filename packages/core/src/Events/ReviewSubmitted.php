<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;

/** A review was handed in, by the reviewer or by an editor for them. */
final readonly class ReviewSubmitted
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public ReviewAssignment $review, public ?User $actor) {}
}

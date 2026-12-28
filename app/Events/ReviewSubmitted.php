<?php

namespace App\Events;

use App\Models\ReviewAssignment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A review was handed in, by the reviewer or by an editor for them. */
final readonly class ReviewSubmitted
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public ReviewAssignment $review, public ?User $actor) {}
}

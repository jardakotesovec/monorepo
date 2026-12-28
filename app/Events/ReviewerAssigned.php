<?php

namespace App\Events;

use App\Models\ReviewAssignment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Somebody was asked to review a submission, for the first time or again. */
final readonly class ReviewerAssigned
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public ReviewAssignment $review, public ?User $actor) {}
}

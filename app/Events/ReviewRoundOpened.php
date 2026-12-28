<?php

namespace App\Events;

use App\Models\ReviewRound;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A submission goes into the next round of review. */
final readonly class ReviewRoundOpened
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public ReviewRound $round, public ?User $actor) {}
}

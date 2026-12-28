<?php

namespace App\Events;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A version waits for its issue and goes online with it. */
final readonly class PublicationScheduled
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Publication $publication, public ?User $actor) {}
}

<?php

namespace App\Events;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A submission has another version, copied from `sourcePublication`. */
final readonly class PublicationVersionCreated
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Publication $publication, public ?User $actor) {}
}

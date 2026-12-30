<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** A version waits to be published: for its issue in a journal, otherwise for its date. */
final readonly class PublicationScheduled
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Publication $publication, public ?User $actor) {}
}

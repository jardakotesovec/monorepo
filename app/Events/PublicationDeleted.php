<?php

namespace App\Events;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A version that was not online was deleted. The model has the last values. It
 * cannot be loaded again, so it goes to queued listeners as it is.
 */
final readonly class PublicationDeleted
{
    use Dispatchable;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Publication $publication, public ?User $actor) {}
}

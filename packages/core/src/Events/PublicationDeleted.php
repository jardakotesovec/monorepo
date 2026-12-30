<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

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

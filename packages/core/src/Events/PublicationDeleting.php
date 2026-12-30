<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/**
 * A version is about to be deleted, in the same transaction. Whoever has something of it that no foreign key deletes, deletes
 * it now. A StateConflict keeps the version.
 */
final readonly class PublicationDeleting
{
    use Dispatchable;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Publication $publication, public ?User $actor) {}
}

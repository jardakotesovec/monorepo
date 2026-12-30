<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/** A version went online. The states of the submission and its current version are up to date. */
final readonly class PublicationPublished
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Publication $publication, public ?User $actor) {}
}

<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/**
 * What a version says was changed: metadata, contributors, references or
 * galleys. It can be online. A listener that is not queued can ask
 * `$publication->wasChanged('title')`.
 */
final readonly class PublicationChanged
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Publication $publication, public ?User $actor) {}
}

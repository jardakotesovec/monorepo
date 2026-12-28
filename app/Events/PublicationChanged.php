<?php

namespace App\Events;

use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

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

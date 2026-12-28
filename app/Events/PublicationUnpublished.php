<?php

namespace App\Events;

use App\Enums\PublicationStatus;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A version is not online any more, or does not wait for its issue any more. It keeps its date, number and issue. */
final readonly class PublicationUnpublished
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(
        public Publication $publication,
        /** Published or scheduled. */
        public PublicationStatus $previousStatus,
        /** It was the version that readers got without asking for a certain one. */
        public bool $wasCurrent,
        public ?User $actor,
    ) {}
}

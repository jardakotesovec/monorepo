<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\User;

/** Somebody works on a submission from now on. */
final readonly class ParticipantAssigned
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public StageAssignment $assignment, public ?User $actor) {}
}

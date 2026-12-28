<?php

namespace App\Events;

use App\Models\StageAssignment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Somebody works on a submission from now on. */
final readonly class ParticipantAssigned
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public StageAssignment $assignment, public ?User $actor) {}
}

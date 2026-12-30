<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** An author has handed in a submission. It has its editors already. */
final readonly class SubmissionSubmitted
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Submission $submission, public ?User $actor) {}
}

<?php

namespace App\Events;

use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** An author has handed in a submission. It has its editors already. */
final readonly class SubmissionSubmitted
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Submission $submission, public ?User $actor) {}
}

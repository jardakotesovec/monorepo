<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** A submission came out of a file with all its versions and files. It can be published already, but it is not news: nobody is told. */
final readonly class SubmissionImported
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null for a command without a user */
    public function __construct(public Submission $submission, public ?User $actor) {}
}

<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** Somebody has begun a submission. It is a draft with its first version, and nobody else knows of it yet. */
final readonly class SubmissionStarted
{
    use Dispatchable, SerializesModels;

    public function __construct(public Submission $submission, public User $actor) {}
}

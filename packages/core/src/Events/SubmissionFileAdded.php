<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** A file was added to a submission: uploaded, or copied from another stage. */
final readonly class SubmissionFileAdded
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public SubmissionFile $file, public ?User $actor) {}
}

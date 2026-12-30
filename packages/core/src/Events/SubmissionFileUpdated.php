<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** The metadata of a file was changed. */
final readonly class SubmissionFileUpdated
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public SubmissionFile $file, public ?User $actor) {}
}

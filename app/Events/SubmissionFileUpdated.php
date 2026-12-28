<?php

namespace App\Events;

use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** The metadata of a file was changed. */
final readonly class SubmissionFileUpdated
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public SubmissionFile $file, public ?User $actor) {}
}

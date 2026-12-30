<?php

namespace App\Events;

use App\Models\Issue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\User;

/** An issue is offline again. Its articles are, too, and wait for the next time. */
final readonly class IssueUnpublished
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Issue $issue, public ?User $actor) {}
}

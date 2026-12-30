<?php

namespace App\Events;

use App\Models\Issue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\User;

/** A new issue came out of a file, before its articles. It can be published already, but nobody is told. */
final readonly class IssueImported
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null for a command without a user */
    public function __construct(public Issue $issue, public ?User $actor) {}
}

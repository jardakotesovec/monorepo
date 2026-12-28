<?php

namespace App\Events;

use App\Models\Issue;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** There is a new issue, not published yet. One from an import comes with IssueImported instead. */
final readonly class IssueCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Issue $issue, public User $actor) {}
}

<?php

namespace App\Events;

use App\Models\Issue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\User;

/** There is a new issue, not published yet. One from an import comes with IssueImported instead. */
final readonly class IssueCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public Issue $issue, public User $actor) {}
}

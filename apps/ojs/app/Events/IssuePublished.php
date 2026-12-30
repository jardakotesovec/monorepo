<?php

namespace App\Events;

use App\Models\Issue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\User;

/** An issue went online. The articles that waited for it have been published already. */
final readonly class IssuePublished
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public Issue $issue,
        /** Null if the system did it. */
        public ?User $actor,
        /** Tell the readers of the journal. */
        public bool $notifyReaders,
    ) {}
}

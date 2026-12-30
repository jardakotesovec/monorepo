<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\UserComment;

/** A reader wrote about an article. It waits for a moderator. */
final readonly class CommentPosted
{
    use Dispatchable;

    public function __construct(public UserComment $comment) {}
}

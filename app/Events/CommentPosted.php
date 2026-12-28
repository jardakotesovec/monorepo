<?php

namespace App\Events;

use App\Models\UserComment;
use Illuminate\Foundation\Events\Dispatchable;

/** A reader wrote about an article. It waits for a moderator. */
final readonly class CommentPosted
{
    use Dispatchable;

    public function __construct(public UserComment $comment) {}
}

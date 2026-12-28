<?php

namespace App\Events;

use App\Models\UserCommentReport;
use Illuminate\Foundation\Events\Dispatchable;

/** A reader finds a comment inappropriate. */
final readonly class CommentReported
{
    use Dispatchable;

    public function __construct(public UserCommentReport $report) {}
}

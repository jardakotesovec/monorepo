<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\UserCommentReport;

/** A reader finds a comment inappropriate. */
final readonly class CommentReported
{
    use Dispatchable;

    public function __construct(public UserCommentReport $report) {}
}

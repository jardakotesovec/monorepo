<?php

namespace App\Events;

use App\Models\Issue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** The description of an issue was edited, so what others know about it is out of date. */
final readonly class IssueChanged
{
    use Dispatchable, SerializesModels;

    public function __construct(public Issue $issue) {}
}

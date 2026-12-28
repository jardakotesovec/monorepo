<?php

namespace App\Events;

use App\Models\Decision;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** An editor has decided or recommended something, and it has taken effect. */
final readonly class DecisionRecorded
{
    use Dispatchable, SerializesModels;

    public function __construct(public Decision $decision) {}
}

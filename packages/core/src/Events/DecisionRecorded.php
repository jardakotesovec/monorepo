<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Decision;

/** An editor has decided or recommended something, and it has taken effect. */
final readonly class DecisionRecorded
{
    use Dispatchable, SerializesModels;

    /** @param bool|null $requestFee ask the authors for the fee that is due, or waive it. Null if there is none, or nobody was asked */
    public function __construct(public Decision $decision, public ?bool $requestFee = null) {}
}

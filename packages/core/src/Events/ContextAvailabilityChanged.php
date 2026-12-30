<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Context;

/** The context went online or offline, see `$context->enabled`. */
final readonly class ContextAvailabilityChanged
{
    use Dispatchable;

    public function __construct(public Context $context) {}
}

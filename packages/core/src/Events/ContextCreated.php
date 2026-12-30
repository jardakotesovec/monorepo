<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Context;

/** The context has all its defaults. Plugins can add theirs. */
final readonly class ContextCreated
{
    use Dispatchable;

    public function __construct(public Context $context) {}
}

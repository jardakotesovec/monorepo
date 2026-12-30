<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Context;

/**
 * The context is about to be deleted, in the same transaction. The last moment
 * to read from it, or to delete what has no foreign key to it.
 */
final readonly class ContextDeleting
{
    use Dispatchable;

    public function __construct(public Context $context) {}
}

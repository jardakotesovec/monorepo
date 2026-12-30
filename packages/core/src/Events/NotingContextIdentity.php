<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/** What is published gets the names of the context of this day, see ContextIdentity. It is not saved yet: a plugin can fill in what only it knows. */
final readonly class NotingContextIdentity
{
    use Dispatchable;

    public function __construct(public Model $published, public Context $context) {}
}

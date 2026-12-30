<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** Somebody made an account for themselves, in a context or on the site. */
final readonly class UserRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user, public ?Context $context) {}
}

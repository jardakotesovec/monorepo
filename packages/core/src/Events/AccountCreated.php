<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/**
 * A manager made an account for somebody and wants them to know. The email leads
 * to the page where they choose a password. The password itself is never sent.
 */
final readonly class AccountCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user, public Context $context, public User $creator) {}
}

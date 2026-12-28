<?php

namespace App\Events;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * A manager made an account for somebody and wants them to know. The email leads
 * to the page where they choose a password. The password itself is never sent.
 */
final readonly class AccountCreated
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user, public Journal $journal, public User $creator) {}
}

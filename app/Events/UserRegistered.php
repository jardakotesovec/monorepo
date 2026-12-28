<?php

namespace App\Events;

use App\Models\Journal;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Somebody made an account for themselves, in a journal or on the site. */
final readonly class UserRegistered
{
    use Dispatchable, SerializesModels;

    public function __construct(public User $user, public ?Journal $journal) {}
}

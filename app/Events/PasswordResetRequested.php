<?php

namespace App\Events;

use App\Models\Journal;
use App\Models\User;
use App\Routing\Page;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use SensitiveParameter;

/**
 * Send the link to choose a new password. Who has the link has the account, so a
 * queued listener has to implement ShouldBeEncrypted, and the link must not be
 * logged.
 */
final readonly class PasswordResetRequested
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        public ?Journal $journal,
        #[SensitiveParameter] private string $token,
    ) {}

    public function link(): string
    {
        return Page::of($this->journal, 'password.reset', ['token' => $this->token, 'email' => $this->user->email]);
    }
}

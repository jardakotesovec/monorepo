<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Routing\Page;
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
        public ?Context $context,
        #[SensitiveParameter] private string $token,
    ) {}

    public function link(): string
    {
        return Page::of($this->context, 'password.reset', ['token' => $this->token, 'email' => $this->user->email]);
    }
}

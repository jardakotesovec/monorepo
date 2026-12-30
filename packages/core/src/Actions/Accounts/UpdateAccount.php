<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Models\User;
use SensitiveParameter;

/** Changes the account of somebody else. */
final readonly class UpdateAccount
{
    public function __construct(private ChangePassword $changePassword, private Audit $audit) {}

    /** @param array<string, mixed> $changes */
    public function handle(User $user, array $changes, #[SensitiveParameter] ?string $password = null): void
    {
        DB::transaction(function () use ($user, $changes, $password) {
            $user->patch($changes);
            $newAddress = $user->isDirty('email');

            if ($newAddress) {
                // Nobody has shown yet that it is theirs, and a link sent to the old one must not open the account.
                $user->date_validated = null;
                Password::deleteToken($user);
            }

            $user->save();

            if ($newAddress) {
                $this->audit->record(AuditEvent::UserEmailChanged, ['targetUserId' => $user->id]);
            }

            if ($password !== null) {
                $this->changePassword->handle($user, $password, $user->must_change_password ?? false);
                $this->audit->record(AuditEvent::UserPasswordChanged, ['targetUserId' => $user->id]);
            }
        });
    }
}

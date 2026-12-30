<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Models\User;

/** Disables an account, which ends its sessions, or enables it again. */
final readonly class ChangeStatus
{
    public function __construct(private Audit $audit) {}

    public function disable(User $user, ?string $reason): void
    {
        DB::transaction(function () use ($user, $reason) {
            $user->update(['disabled' => true, 'disabled_reason' => $reason]);
            // They are refused from now on, and must not work again when the account is enabled.
            $user->forceFill(['remember_token' => null])->save();
            if (config('session.driver') === 'database') {
                DB::table(config('session.table'))->where('user_id', $user->id)->delete();
            }
            // One of them could be the link that enables the account.
            $user->invitations()->open()->update(['status' => InvitationStatus::Cancelled]);
            $this->audit->record(AuditEvent::UserDisabled, ['targetUserId' => $user->id]);
        });
    }

    public function enable(User $user): void
    {
        $user->update(['disabled' => false, 'disabled_reason' => null]);
        $this->audit->record(AuditEvent::UserEnabled, ['targetUserId' => $user->id]);
    }
}

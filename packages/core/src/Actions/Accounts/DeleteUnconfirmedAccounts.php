<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Models\User;

/**
 * Deletes the accounts of people who registered but never opened the link in the
 * mail. They have never been signed in. Accounts that a manager made or
 * disabled have no such open invitation and stay.
 */
final readonly class DeleteUnconfirmedAccounts
{
    public function __construct(private Audit $audit) {}

    /** @return int how many */
    public function handle(): int
    {
        $users = User::query()
            ->where('disabled', 1)
            ->whereNull('date_validated')
            ->whereNull('date_last_login')
            ->where('date_registered', '<', now()->subDays(config('pkp.delete_unvalidated_days')))
            ->whereHas('invitations', fn (Builder $invitations) => $invitations
                ->where('type', InvitationType::Registration)
                ->where('status', InvitationStatus::Pending)
                ->where('expiry_date', '<', now()))
            // Something was done with it anyway.
            ->whereDoesntHave('stageAssignments')
            ->get();

        foreach ($users as $user) {
            DB::transaction(function () use ($user) {
                $user->delete();
                $this->audit->record(AuditEvent::UserDeleted, ['targetUserId' => $user->id]);
            });
        }

        return $users->count();
    }
}

<?php

namespace App\Actions\Accounts;

use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Enums\InvitationStatus;
use App\Enums\InvitationType;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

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
            ->where('date_registered', '<', now()->subDays(config('ojs.delete_unvalidated_days')))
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

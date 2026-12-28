<?php

namespace App\Queries;

use App\Enums\NotificationType;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/** To whom a message to roles goes: everybody once who has one of them now and has not unsubscribed. */
final class BulkEmailRecipients
{
    /**
     * @param  list<int>  $userGroupIds
     * @return Builder<User>
     */
    public function of(Journal $journal, array $userGroupIds): Builder
    {
        return User::query()
            ->where('disabled', 0)
            ->whereHas('memberships', fn (Builder $memberships) => $memberships->active()->whereIn('user_group_id', $userGroupIds))
            ->whereDoesntHave('notificationOptOuts', fn (Builder $optOuts) => $optOuts
                ->where('context_id', $journal->id)
                ->where('setting_value', (string) NotificationType::MessageFromJournal->value));
    }
}

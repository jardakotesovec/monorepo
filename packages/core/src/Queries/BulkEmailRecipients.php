<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** To whom a message to roles goes: everybody once who has one of them now and has not unsubscribed. */
final class BulkEmailRecipients
{
    /**
     * @param  list<int>  $userGroupIds
     * @return Builder<User>
     */
    public function of(Context $context, array $userGroupIds): Builder
    {
        return User::query()
            ->where('disabled', 0)
            ->whereHas('memberships', fn (Builder $memberships) => $memberships->active()->whereIn('user_group_id', $userGroupIds))
            ->whereDoesntHave('notificationOptOuts', fn (Builder $optOuts) => $optOuts
                ->where('context_id', $context->id)
                ->where('setting_value', (string) NotificationType::MessageFromContext->value));
    }
}

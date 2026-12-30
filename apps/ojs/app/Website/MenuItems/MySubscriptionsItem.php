<?php

namespace App\Website\MenuItems;

use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;

final class MySubscriptionsItem extends JournalMenuItem
{
    public const string NAME = 'NMI_TYPE_MY_SUBSCRIPTIONS';

    public function name(): string
    {
        return self::NAME;
    }

    public function title(): string
    {
        return __('user.subscriptions.mySubscriptions');
    }

    public function description(): string
    {
        return __('manager.navigationMenus.mySubscriptions.description');
    }

    public function condition(): string
    {
        return __('manager.navigationMenus.mySubscriptions.conditionalWarning');
    }

    protected function path(): string
    {
        return 'user/subscriptions';
    }

    protected function isShown(Journal $journal, ?User $reader): bool
    {
        return $reader !== null && $this->sellsSubscriptions($journal);
    }
}

<?php

namespace App\Website\MenuItems;

use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;

final class SubscriptionsItem extends JournalMenuItem
{
    public const string NAME = 'NMI_TYPE_SUBSCRIPTIONS';

    public function name(): string
    {
        return self::NAME;
    }

    public function title(): string
    {
        return __('navigation.subscriptions');
    }

    public function description(): string
    {
        return __('manager.navigationMenus.subscriptions.description');
    }

    public function condition(): string
    {
        return __('manager.navigationMenus.subscriptions.conditionalWarning');
    }

    protected function path(): string
    {
        return 'about/subscriptions';
    }

    protected function isShown(Journal $journal, ?User $reader): bool
    {
        return $this->sellsSubscriptions($journal);
    }
}

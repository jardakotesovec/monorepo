<?php

namespace App\Website\MenuItems;

use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** A page that only journals have. The names are from version 3, so that the menus stay as they are. */
abstract class JournalMenuItem implements MenuItemType
{
    /** Below the address of the journal. */
    abstract protected function path(): string;

    abstract protected function isShown(Journal $journal, ?User $reader): bool;

    public function condition(): ?string
    {
        return null;
    }

    public function isForSite(): bool
    {
        return false;
    }

    public function url(NavigationMenuItem $item, Journal|Site $owner, ?User $reader): ?string
    {
        return $owner instanceof Journal && $this->isShown($owner, $reader) ? url("$owner->path/{$this->path()}") : null;
    }

    protected function sellsSubscriptions(Journal $journal): bool
    {
        return $journal->publishing_mode === PublishingMode::Subscription;
    }
}

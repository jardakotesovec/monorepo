<?php

namespace App\Website\MenuItems;

use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;

final class ArchiveItem extends JournalMenuItem
{
    public const string NAME = 'NMI_TYPE_ARCHIVES';

    public function name(): string
    {
        return self::NAME;
    }

    public function title(): string
    {
        return __('navigation.archives');
    }

    public function description(): string
    {
        return __('manager.navigationMenus.archives.description');
    }

    protected function path(): string
    {
        return 'issue/archive';
    }

    protected function isShown(Journal $journal, ?User $reader): bool
    {
        return $journal->publishing_mode !== PublishingMode::None;
    }
}

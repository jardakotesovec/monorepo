<?php

namespace App\Website\Blocks\Sidebar;

use App\Extensions\Contracts\SidebarBlock;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;

/** A link to the makers of the application. */
final readonly class DevelopedByBlock implements SidebarBlock
{
    public function key(): string
    {
        return 'developedbyblockplugin';
    }

    public function title(): string
    {
        return __('plugins.block.developedBy.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.developed-by';
    }

    public function data(Journal|Site $owner, ?User $reader): array
    {
        return [];
    }
}

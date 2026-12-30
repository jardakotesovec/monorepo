<?php

namespace Pkp\Core\Website\Blocks\Sidebar;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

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

    public function data(Context|Site $owner, ?User $reader): array
    {
        return [];
    }
}

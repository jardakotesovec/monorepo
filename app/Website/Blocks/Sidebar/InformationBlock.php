<?php

namespace App\Website\Blocks\Sidebar;

use App\Extensions\Contracts\SidebarBlock;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;

/** Links to the information for readers, authors and librarians. */
final readonly class InformationBlock implements SidebarBlock
{
    public function key(): string
    {
        return 'informationblockplugin';
    }

    public function title(): string
    {
        return __('plugins.block.information.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.information';
    }

    public function data(Journal|Site $owner, ?User $reader): ?array
    {
        if ($owner instanceof Site) {
            return null;
        }

        $pages = array_filter([
            'readers' => $owner->reader_information->isEmpty() ? null : __('navigation.infoForReaders'),
            'authors' => $owner->author_information->isEmpty() ? null : __('navigation.infoForAuthors'),
            'librarians' => $owner->librarian_information->isEmpty() ? null : __('navigation.infoForLibrarians'),
        ]);

        return $pages === [] ? null : ['pages' => $pages, 'url' => url("$owner->path/information")];
    }
}

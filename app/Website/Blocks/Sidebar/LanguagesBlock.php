<?php

namespace App\Website\Blocks\Sidebar;

use App\Extensions\Contracts\SidebarBlock;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Website\PageLanguages;

/** This page in the other languages. */
final readonly class LanguagesBlock implements SidebarBlock
{
    public function __construct(private PageLanguages $languages) {}

    public function key(): string
    {
        return 'languagetoggleblockplugin';
    }

    public function title(): string
    {
        return __('plugins.block.languageToggle.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.languages';
    }

    public function data(Journal|Site $owner, ?User $reader): ?array
    {
        $languages = $this->languages->ofThisPage($owner);

        return count($languages) < 2 ? null : ['languages' => $languages];
    }
}

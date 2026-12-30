<?php

namespace Pkp\Core\Website\Blocks\Sidebar;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Website\PageLanguages;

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

    public function data(Context|Site $owner, ?User $reader): ?array
    {
        $languages = $this->languages->ofThisPage($owner);

        return count($languages) < 2 ? null : ['languages' => $languages];
    }
}

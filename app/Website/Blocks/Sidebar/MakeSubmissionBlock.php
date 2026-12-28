<?php

namespace App\Website\Blocks\Sidebar;

use App\Extensions\Contracts\SidebarBlock;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;

/** The way to a new submission. */
final readonly class MakeSubmissionBlock implements SidebarBlock
{
    public function key(): string
    {
        return 'makesubmissionblockplugin';
    }

    public function title(): string
    {
        return __('plugins.block.makeSubmission.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.make-submission';
    }

    public function data(Journal|Site $owner, ?User $reader): ?array
    {
        return $owner instanceof Site ? null : ['url' => url("$owner->path/about/submissions")];
    }
}

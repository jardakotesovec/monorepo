<?php

namespace Pkp\Core\Website\Blocks\Sidebar;

use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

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

    public function data(Context|Site $owner, ?User $reader): ?array
    {
        return $owner instanceof Site ? null : ['url' => url("$owner->path/about/submissions")];
    }
}

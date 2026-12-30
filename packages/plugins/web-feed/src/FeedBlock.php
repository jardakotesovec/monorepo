<?php

namespace WebFeed;

use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** Links to the feeds with the latest publications. */
final readonly class FeedBlock implements SidebarBlock
{
    public function key(): string
    {
        return 'webfeedblockplugin';
    }

    public function title(): string
    {
        return __('plugins.generic.webfeed.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.feeds';
    }

    public function data(Context|Site $owner, ?User $reader): ?array
    {
        return $owner instanceof Site || $owner->publishing_mode === PublishingMode::None ? null : [
            'name' => 'web_feed',
            'title' => __('plugins.generic.webfeed.blockTitle'),
            'url' => WebFeedPlugin::url($owner),
        ];
    }
}

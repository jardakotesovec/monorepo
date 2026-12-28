<?php

namespace AnnouncementFeed;

use App\Extensions\Contracts\SidebarBlock;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;

/** Links to the feeds with the announcements. */
final readonly class FeedBlock implements SidebarBlock
{
    public function key(): string
    {
        return 'announcementfeedblockplugin';
    }

    public function title(): string
    {
        return __('plugins.generic.announcementfeed.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.feeds';
    }

    public function data(Journal|Site $owner, ?User $reader): ?array
    {
        return $owner instanceof Site || ! $owner->enable_announcements ? null : [
            'name' => 'announcement_feed',
            'title' => __('announcement.announcements'),
            'url' => AnnouncementFeedPlugin::url($owner),
        ];
    }
}

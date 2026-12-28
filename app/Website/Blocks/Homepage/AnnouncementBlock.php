<?php

namespace App\Website\Blocks\Homepage;

use App\Extensions\Contracts\HomepageBlock;
use App\Models\Announcement;
use App\Models\Journal;
use App\Models\Site;
use App\Queries\AnnouncementList;

/** The newest announcement, and links to as many more as the managers want. */
final readonly class AnnouncementBlock implements HomepageBlock
{
    public function __construct(private AnnouncementList $announcements) {}

    public function key(): string
    {
        return 'homepage-blocks.announcement';
    }

    public function title(): string
    {
        return __('manager.announcements.latest');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.announcement';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return true;
    }

    public function data(Journal|Site $owner): ?array
    {
        if (! $owner->enable_announcements || ! $owner->num_announcements_homepage) {
            return null;
        }

        $announcements = $this->announcements->forReaders($owner)->limit($owner->num_announcements_homepage)->get()
            ->each(fn (Announcement $announcement) => $announcement->setRelation('journal', $owner instanceof Journal ? $owner : null));

        return $announcements->isEmpty() ? null : ['announcement' => $announcements->shift(), 'more' => $announcements];
    }
}

<?php

namespace Pkp\Core\Website\Blocks\Homepage;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\AnnouncementList;

/** The newest announcement, and links to as many more as the managers want. */
final readonly class AnnouncementBlock implements HomepageBlock
{
    public function __construct(private AnnouncementList $announcements, private PublicFiles $files) {}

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

    public function isFor(Context|Site $owner): bool
    {
        return true;
    }

    public function data(Context|Site $owner): ?array
    {
        if (! $owner->enable_announcements || ! $owner->num_announcements_homepage) {
            return null;
        }

        $announcements = $this->announcements->forReaders($owner)->limit($owner->num_announcements_homepage)->get()
            ->each(fn (Announcement $announcement) => $announcement->setRelation('context', $owner instanceof Context ? $owner : null));

        if ($announcements->isEmpty()) {
            return null;
        }

        $newest = $announcements->shift();

        return [
            'announcement' => $newest,
            'image' => $this->files->in(Announcement::IMAGE_FOLDER)->describe($owner, $newest->image),
            'more' => $announcements,
        ];
    }
}

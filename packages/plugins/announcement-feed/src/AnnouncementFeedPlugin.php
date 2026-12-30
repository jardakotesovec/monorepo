<?php

namespace AnnouncementFeed;

use Pkp\Core\Events\HeadComposing;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Feeds\Feed;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\Plugin;

final class AnnouncementFeedPlugin extends Plugin
{
    public static function settings(): array
    {
        $label = 'plugins.generic.announcementfeed.settings';

        return [
            Field::string('display_page')->label("$label.displayPage")->default('homepage')->options([
                'all' => "$label.all",
                'homepage' => "$label.homepage",
                'announcement' => "$label.announcement",
            ]),
            Field::integer('recent_items')->label("$label.recentItems")->default(30)->rules('required', 'min:1', 'max:'.AnnouncementFeed::MOST_ITEMS),
        ];
    }

    public function boot(): void
    {
        $this->extend(SidebarBlock::class, FeedBlock::class);

        $this->listen(HeadComposing::class, function (HeadComposing $event) {
            if ($event->context?->enable_announcements && $this->isShownOn($event->page)) {
                Feed::announce($event->head, __('announcement.announcements'), self::url($event->context));
            }
        });
    }

    /** To which the format is added. */
    public static function url(Context $context): string
    {
        return url("$context->path/gateway/plugin/AnnouncementFeedGatewayPlugin");
    }

    /** @param string|null $page the name of its route */
    private function isShownOn(?string $page): bool
    {
        $isAnnouncement = str_starts_with((string) $page, 'context.announcement.');

        return match ($this->setting('display_page')) {
            'all' => true,
            'announcement' => $isAnnouncement,
            default => $isAnnouncement || $page === 'context.home',
        };
    }
}

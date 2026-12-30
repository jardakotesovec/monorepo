<?php

namespace AnnouncementFeed;

use Illuminate\Http\Response;
use Pkp\Core\Feeds\Feed;
use Pkp\Core\Feeds\FeedEntry;
use Pkp\Core\Feeds\FeedFormat;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Queries\AnnouncementList;
use Pkp\Core\Support\Html;

/** The latest announcements that have not expired. */
final readonly class AnnouncementFeed
{
    public const int MOST_ITEMS = 500;

    public function __construct(private PluginManager $plugins, private AnnouncementList $announcements) {}

    public function __invoke(Context $context, FeedFormat $format): Response
    {
        abort_unless($context->enable_announcements, 404);

        $count = (int) $this->plugins->settings('announcement-feed', $context)->get('recent_items') ?: 30;
        $announcements = $this->announcements->forReaders($context)->limit(min($count, self::MOST_ITEMS))->get();

        return new Feed(
            context: $context,
            title: "$context->name: ".__('announcement.announcements'),
            url: AnnouncementFeedPlugin::url($context)."/$format->value",
            entries: $announcements->map(fn (Announcement $announcement) => new FeedEntry(
                title: implode(': ', array_filter([$announcement->type?->name->best(), $announcement->title->best()], filled(...))),
                url: $announcement->setRelation('context', $context)->url(),
                published: $announcement->date_posted,
                updated: $announcement->date_posted,
                summary: Html::clean($announcement->description->best() ?: $announcement->description_short->best()),
            ))->all(),
        )->toResponse($format);
    }
}

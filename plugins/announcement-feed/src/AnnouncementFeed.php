<?php

namespace AnnouncementFeed;

use App\Feeds\Feed;
use App\Feeds\FeedEntry;
use App\Feeds\FeedFormat;
use App\Models\Announcement;
use App\Models\Journal;
use App\Plugins\PluginManager;
use App\Queries\AnnouncementList;
use App\Support\Html;
use Illuminate\Http\Response;

/** The latest announcements that have not expired. */
final readonly class AnnouncementFeed
{
    public const int MOST_ITEMS = 500;

    public function __construct(private PluginManager $plugins, private AnnouncementList $announcements) {}

    public function __invoke(Journal $journal, FeedFormat $format): Response
    {
        abort_unless($journal->enable_announcements, 404);

        $count = (int) $this->plugins->settings('announcement-feed', $journal)->get('recent_items') ?: 30;
        $announcements = $this->announcements->forReaders($journal)->limit(min($count, self::MOST_ITEMS))->get();

        return new Feed(
            journal: $journal,
            title: "$journal->name: ".__('announcement.announcements'),
            url: AnnouncementFeedPlugin::url($journal)."/$format->value",
            entries: $announcements->map(fn (Announcement $announcement) => new FeedEntry(
                title: implode(': ', array_filter([$announcement->type?->name->best(), $announcement->title->best()], filled(...))),
                url: $announcement->setRelation('journal', $journal)->url(),
                published: $announcement->date_posted,
                updated: $announcement->date_posted,
                summary: Html::clean($announcement->description->best() ?: $announcement->description_short->best()),
            ))->all(),
        )->toResponse($format);
    }
}

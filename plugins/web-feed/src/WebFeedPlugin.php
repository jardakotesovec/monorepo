<?php

namespace WebFeed;

use App\Enums\PublishingMode;
use App\Events\HeadComposing;
use App\Extensions\Contracts\SidebarBlock;
use App\Feeds\Feed;
use App\Fields\Field;
use App\Models\Journal;
use App\Plugins\Plugin;

final class WebFeedPlugin extends Plugin
{
    public static function settings(): array
    {
        $label = 'plugins.generic.webfeed.settings';

        return [
            Field::string('display_page')->label("$label.displayPage")->default('homepage')->options([
                'all' => "$label.all",
                'homepage' => "$label.homepageAndIssues",
                'issue' => "$label.issue",
            ]),
            Field::string('display_items')->label("$label.displayItems")->default('recent')->options([
                'recent' => "$label.recent",
                'issue' => "$label.currentIssue",
            ]),
            Field::integer('recent_items')->label("$label.recentArticles")->default(30)
                ->rules('required', 'min:1', 'max:'.ArticleFeed::MOST_ITEMS)->onlyIf('display_items', 'recent'),
            Field::boolean('include_identifiers')->label("$label.includeIdentifiers"),
        ];
    }

    public function boot(): void
    {
        $this->extend(SidebarBlock::class, FeedBlock::class);

        $this->listen(HeadComposing::class, function (HeadComposing $event) {
            if ($event->journal !== null && $event->journal->publishing_mode !== PublishingMode::None && $this->isShownOn($event->page)) {
                Feed::announce($event->head, __('plugins.generic.webfeed.blockTitle'), self::url($event->journal));
            }
        });
    }

    /** To which the format is added. */
    public static function url(Journal $journal): string
    {
        return url("$journal->path/gateway/plugin/WebFeedGatewayPlugin");
    }

    /** @param string|null $page the name of its route */
    private function isShownOn(?string $page): bool
    {
        $isIssue = str_starts_with((string) $page, 'issue.');

        return match ($this->setting('display_page')) {
            'all' => true,
            'issue' => $isIssue,
            default => $isIssue || $page === 'journal.home',
        };
    }
}

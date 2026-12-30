<?php

namespace WebFeed\Ojs;

use Pkp\Core\Fields\Field;
use WebFeed\WebFeedPlugin;
use WebFeed\WorkFeed;

/** A journal can also have the feed of its current issue, and links to it on the pages of issues. */
final class JournalFeedPlugin extends WebFeedPlugin
{
    public static function settings(): array
    {
        $label = 'plugins.generic.webfeed.settings';
        [$page, $number, $identifiers] = parent::settings();

        return [
            $page->options(['all' => "$label.all", 'homepage' => "$label.homepageAndIssues", 'issue' => "$label.issue"]),
            Field::string('display_items')->label("$label.displayItems")->default('recent')->options([
                'recent' => "$label.recent",
                'issue' => "$label.currentIssue",
            ]),
            $number->onlyIf('display_items', 'recent'),
            $identifiers,
        ];
    }

    public function register(): void
    {
        $this->app->bind(WorkFeed::class, ArticleFeed::class);
    }

    protected function isShownOn(?string $page): bool
    {
        $isIssue = str_starts_with((string) $page, 'issue.');

        return $this->setting('display_page') === 'issue' ? $isIssue : $isIssue || parent::isShownOn($page);
    }
}

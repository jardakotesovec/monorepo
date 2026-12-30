<?php

namespace WebFeed;

use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Events\HeadComposing;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Feeds\Feed;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\Plugin;

class WebFeedPlugin extends Plugin
{
    public static function settings(): array
    {
        $label = 'plugins.generic.webfeed.settings';

        return [
            Field::string('display_page')->label("$label.displayPage")->default('homepage')->options([
                'all' => "$label.all",
                'homepage' => "$label.homepage",
            ]),
            Field::integer('recent_items')->label("$label.recentArticles")->default(30)
                ->rules('required', 'min:1', 'max:'.WorkFeed::MOST_ITEMS),
            Field::boolean('include_identifiers')->label("$label.includeIdentifiers"),
        ];
    }

    public function boot(): void
    {
        $this->extend(SidebarBlock::class, FeedBlock::class);

        $this->listen(HeadComposing::class, function (HeadComposing $event) {
            if ($event->context !== null && $event->context->publishing_mode !== PublishingMode::None && $this->isShownOn($event->page)) {
                Feed::announce($event->head, __('plugins.generic.webfeed.blockTitle'), self::url($event->context));
            }
        });
    }

    /** To which the format is added. */
    public static function url(Context $context): string
    {
        return url("$context->path/gateway/plugin/WebFeedGatewayPlugin");
    }

    /** @param string|null $page the name of its route */
    protected function isShownOn(?string $page): bool
    {
        return $this->setting('display_page') === 'all' || $page === 'context.home';
    }
}

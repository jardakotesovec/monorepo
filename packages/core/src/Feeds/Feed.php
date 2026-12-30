<?php

namespace Pkp\Core\Feeds;

use Carbon\CarbonInterface;
use Illuminate\Http\Response;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\Html;
use Pkp\Core\Website\Head;

/** News of a context, for programs that ask for them regularly. */
final readonly class Feed
{
    public string $name;

    public string $homeUrl;

    public string $description;

    public string $language;

    /**
     * @param  string  $title  of the feed, e.g. with the name of the context
     * @param  string  $url  of itself
     * @param  list<FeedEntry>  $entries
     * @param  CarbonInterface|null  $updated  null: when the last entry was
     */
    public function __construct(
        public Context $context,
        public string $title,
        public string $url,
        public array $entries,
        private ?CarbonInterface $updated = null,
    ) {
        $this->name = (string) $context->name;
        $this->homeUrl = url($context->path);
        $this->description = Html::text((string) $context->description) ?: Html::text((string) $context->search_description);
        $this->language = Languages::toBcp47(app()->getLocale());
    }

    /** Without entries it is a day, so that the feed is not a new one each time somebody asks. */
    public function updated(): CarbonInterface
    {
        return $this->updated ?? collect($this->entries)->max(fn (FeedEntry $entry) => $entry->updated) ?? today();
    }

    public function licenseTerms(): string
    {
        return Html::text((string) $this->context->license_terms);
    }

    public function toResponse(FeedFormat $format): Response
    {
        return new Response($format->write($this), headers: ['Content-Type' => $format->mimeType().'; charset=utf-8']);
    }

    /**
     * Tells browsers and feed readers that a page has feeds.
     *
     * @param  string  $url  to which the format is added
     */
    public static function announce(Head $head, string $title, string $url): void
    {
        foreach (FeedFormat::cases() as $format) {
            $head->link('alternate', "$url/$format->value", ['type' => $format->mimeType(), 'title' => "$title ({$format->label()})"]);
        }
    }
}

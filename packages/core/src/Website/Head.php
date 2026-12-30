<?php

namespace Pkp\Core\Website;

use Closure;
use Pkp\Core\Support\Html;
use Stringable;

/**
 * What a page says about itself to browsers, search engines and other
 * machines. A controller makes it, listeners to HeadComposing add to it, and
 * the layout prints it.
 *
 *     Head::page($article->title)
 *         ->description($article->abstract)
 *         ->canonical(fn () => $article->url())
 *         ->meta('citation_title', $article->title)
 *
 * All texts may have markup. It is taken out, so escape what is plain text.
 */
final class Head
{
    public private(set) string $title;

    public private(set) string $description = '';

    /** @var (Closure(): string)|null */
    public private(set) ?Closure $canonical = null;

    /** @var array{url: string, alt: string}|null */
    public private(set) ?array $image = null;

    /** As Open Graph calls it: website, article. */
    public private(set) string $type = 'website';

    public private(set) bool $isIndexed = true;

    /** The context is named in the title of all pages but its home page. */
    public private(set) bool $namesWebsite = true;

    /** @var list<array{name: string, content: string, lang: string|null}> */
    public private(set) array $meta = [];

    /** @var list<array<string, string>> attributes */
    public private(set) array $links = [];

    /** @var array<string, string> */
    public private(set) array $cssVariables = [];

    private function __construct(string|Stringable|null $title)
    {
        $this->title = self::plain($title);
    }

    public static function page(string|Stringable|null $title): self
    {
        return new self($title);
    }

    /** The title is that of the context or the site itself. */
    public static function home(string|Stringable|null $title): self
    {
        $head = new self($title);
        $head->namesWebsite = false;

        return $head;
    }

    /** Of a list that has several pages. */
    public function pageNumber(int $page): self
    {
        if ($page > 1) {
            $this->title .= __('common.titleSeparator').__('common.pageNumber', ['pageNumber' => $page]);
        }

        return $this;
    }

    /** For search results and previews. Long texts are cut. */
    public function description(string|Stringable|null $text): self
    {
        $text = preg_replace('/\s+/u', ' ', self::plain($text));
        $this->description = mb_strlen($text) <= 300 ? $text : rtrim(mb_substr($text, 0, 299)).'…';

        return $this;
    }

    /**
     * The one address of what the page shows, if it has several. By default it
     * is the present one without its query.
     *
     * @param  Closure(): string  $url  writes it. It is called for each language, so it must use url() or route()
     */
    public function canonical(Closure $url): self
    {
        $this->canonical = $url;

        return $this;
    }

    public function image(?string $url, ?string $alt = null): self
    {
        $this->image = $url === null ? null : ['url' => $url, 'alt' => (string) $alt];

        return $this;
    }

    public function type(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function noIndex(): self
    {
        $this->isIndexed = false;

        return $this;
    }

    /** One `<meta name="…">`. Nothing is added for an empty value. Call it again for more of the same name. */
    public function meta(string $name, string|Stringable|int|null $content, ?string $lang = null): self
    {
        $content = self::plain((string) $content);

        if ($content !== '') {
            $this->meta[] = ['name' => $name, 'content' => $content, 'lang' => $lang];
        }

        return $this;
    }

    /** One `<link rel="…">`, e.g. a feed: `link('alternate', $url, ['type' => 'application/atom+xml'])`. */
    public function link(string $rel, string $href, array $attributes = []): self
    {
        $this->links[] = ['rel' => $rel, 'href' => $href, ...$attributes];

        return $this;
    }

    /** For plugins that change what the theme computed, e.g. its fonts. */
    public function cssVariable(string $name, string $value): self
    {
        $this->cssVariables[$name] = $value;

        return $this;
    }

    private static function plain(string|Stringable|null $text): string
    {
        return Html::text((string) $text);
    }
}

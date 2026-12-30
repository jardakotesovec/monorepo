<?php

namespace Pkp\Core\Website;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Routing\UrlGenerator;

/** Where a page is in the other languages. */
final readonly class PageLanguages
{
    public function __construct(private Request $request, private UrlGenerator $urls) {}

    /** @return list<PageLanguage> for the reader to choose. The rest of the address stays as it is */
    public function ofThisPage(Context|Site $owner): array
    {
        // Only pages can be opened again in another language, not what a form was sent to.
        $path = $this->request->isMethodSafe() ? $this->request->path() : ($owner->path ?? 'index');
        $query = $this->request->isMethodSafe() ? $this->request->getQueryString() : null;

        return $this->of($owner, fn () => $this->urls->to($path).($query === null ? '' : "?$query"));
    }

    /**
     * @param  Closure(): string  $url  writes the address
     * @return list<PageLanguage>
     */
    public function of(Context|Site $owner, Closure $url): array
    {
        return array_map(fn (string $locale) => new PageLanguage(
            $locale,
            Languages::toBcp47($locale),
            Languages::name($locale),
            $this->in($owner, $locale, $url),
            $locale === app()->getLocale(),
        ), $owner->locales());
    }

    /**
     * Pages of the site have no language in their address. One that is added
     * is understood and remembered for the next pages.
     *
     * @param  Closure(): string  $url
     */
    private function in(Context|Site $owner, string $locale, Closure $url): string
    {
        if ($owner instanceof Context) {
            return $this->urls->inLanguage($locale, $url);
        }

        $root = $this->urls->to('/');
        $rest = preg_replace('~^/index(?=[/?]|$)~', '', substr($url(), strlen($root)));

        return "$root/index/$locale$rest";
    }
}

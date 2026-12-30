<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Response;

/**
 * Chooses the language: that of the address, the one chosen before, the one the
 * browser asks for, or the primary language of the context.
 *
 * Pages of a context in several languages have the language in their address,
 * so that search engines find all of them.
 */
final readonly class SetLocale
{
    /** Holds the language that was chosen last on this site. It outlives the session, and has nothing to hide. */
    public const string COOKIE = 'currentLocale';

    private const int A_YEAR = 60 * 24 * 365;

    public function __construct(private CurrentContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $available = $this->context->get()?->locales() ?? Site::current()->locales();
        $inUrl = $request->attributes->get(RewriteUrl::LOCALE);
        $locale = $this->choose($request, $available, $inUrl);

        app()->setLocale($locale);

        $response = $this->respond($request, $next, $available, $inUrl);

        // Only what an address says is a choice. A context in one language must not change that of the next one.
        if ($inUrl === $locale && $request->cookie(self::COOKIE) !== $locale) {
            $response->headers->setCookie(self::remember($locale));
        }

        return $response;
    }

    /** @param list<string> $available */
    private function respond(Request $request, Closure $next, array $available, ?string $inUrl): Response
    {
        $locale = app()->getLocale();
        $isPage = $request->isMethod('GET') && ! $request->is('api/*') && ! $request->expectsJson() && $request->route('context') !== null
            // A file is the same in all languages.
            && ! $request->routeIs('article.download', 'article.version.download', 'issue.galley.download');

        // The language is missing, not offered, or superfluous.
        if ($isPage && $inUrl !== (count($available) > 1 ? $locale : null)) {
            // What a form has to say is for the page that comes next.
            if ($request->hasSession()) {
                $request->session()->reflash();
            }

            return redirect()->to($this->canonical($request));
        }

        $response = $next($request);
        $response->headers->set('Content-Language', Languages::toBcp47($locale));

        return $response;
    }

    public static function remember(string $locale): Cookie
    {
        return cookie(self::COOKIE, $locale, self::A_YEAR);
    }

    /** @param list<string> $available */
    private function choose(Request $request, array $available, ?string $inUrl): string
    {
        foreach ([$inUrl, $request->cookie(self::COOKIE)] as $locale) {
            if (is_string($locale) && in_array($locale, $available, true)) {
                return $locale;
            }
        }

        return Languages::match($request->getLanguages(), $available) ?? $available[0];
    }

    /** The same address, with the language added by the URL generator. */
    private function canonical(Request $request): string
    {
        $query = $request->getQueryString();

        return url($request->path()).($query === null ? '' : "?$query");
    }
}

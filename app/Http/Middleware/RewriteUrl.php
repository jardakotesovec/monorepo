<?php

namespace App\Http\Middleware;

use App\Localization\Languages;
use App\Routing\JournalDirectory;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Brings the addresses of pages into the one form the routes are written for:
 * /{journal}/{page}. Runs before the route is chosen.
 *
 *   /index.php/journal/about      leads to /journal/about, for links on paper and in DOIs
 *   /index.php?journal=journal&page=about   the same, as servers without path info wrote it until 3.3
 *   /journal/fr_CA/about          the language is taken out and remembered
 *   https://journal.org/about     the journal is added if it has its own address
 */
final readonly class RewriteUrl
{
    public const string LOCALE = 'url_locale';

    public function __construct(private JournalDirectory $journals) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (Str::startsWith($request->getRequestUri(), $request->getBasePath().'/index.php')) {
            if ($request->isMethodSafe()) {
                return redirect()->to($this->withoutIndex($request), 301);
            }

            // What is sent to such an address would be lost on the way to another. The addresses in the answer are the new ones.
            $request = $this->withPath($request, ltrim($request->getPathInfo(), '/'));
            app()->instance('request', $request);
        }

        if ($request->is('api/*', 'build/*', 'public/*', 'up')) {
            return $next($request);
        }

        $segments = $request->segments();

        if (($path = $this->journals->pathForHost($request->getHost())) && ($segments[0] ?? null) !== $path) {
            array_unshift($segments, $path);
        }

        // The site was called so once.
        if (($segments[0] ?? null) === '_') {
            $segments[0] = 'index';
        }

        $locale = $segments[1] ?? null;

        if ($locale !== null && Languages::exists($locale) && $this->isJournalOrSite($segments[0])) {
            array_splice($segments, 1, 1);
        } else {
            $locale = null;
        }

        if ($segments === $request->segments()) {
            return $next($request);
        }

        $rewritten = $this->withPath($request, implode('/', array_map(rawurlencode(...), $segments)));
        $rewritten->attributes->set(self::LOCALE, $locale);
        app()->instance('request', $rewritten);

        return $next($rewritten);
    }

    private function isJournalOrSite(string $segment): bool
    {
        return $segment === 'index' || $this->journals->locales($segment) !== null;
    }

    private function withoutIndex(Request $request): string
    {
        $root = $request->getSchemeAndHttpHost().Str::replaceFirst('/index.php', '', $request->getBasePath()).'/';

        return $root.($this->fromQuery($request) ?? ltrim(Str::after($request->getRequestUri(), '/index.php'), '/'));
    }

    /** E.g. "journal/article/view/12" from ?journal=journal&page=article&op=view&path[]=12, with the rest of the query. */
    private function fromQuery(Request $request): ?string
    {
        $query = $request->query();
        $isPath = fn (mixed $part) => is_string($part) && $part !== '';

        if (trim($request->getPathInfo(), '/') !== '' || ! $isPath($query['journal'] ?? null)) {
            return null;
        }

        $path = array_filter([$query['journal'], $query['page'] ?? null, $query['op'] ?? null, ...Arr::wrap($query['path'] ?? [])], $isPath);
        $rest = Arr::query(Arr::except($query, ['journal', 'page', 'op', 'path']));

        return implode('/', array_map(rawurlencode(...), $path)).($rest === '' ? '' : "?$rest");
    }

    private function withPath(Request $request, string $path): Request
    {
        $query = $request->getQueryString();
        $server = $request->server->all();
        $server['REQUEST_URI'] = $request->getBasePath()."/$path".($query === null ? '' : "?$query");

        return $request->duplicate(server: $server);
    }
}

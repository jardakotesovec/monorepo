<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Routing\ContextDirectory;
use Symfony\Component\HttpFoundation\Response;

/**
 * Brings the addresses of pages into the one form the routes are written for:
 * /{context}/{page}. Runs before the route is chosen.
 *
 *   /index.php/context/about      leads to /context/about, for links on paper and in DOIs
 *   /index.php?context=context&page=about   the same, as servers without path info wrote it until 3.3
 *   /context/fr_CA/about          the language is taken out and remembered
 *   https://context.org/about     the context is added if it has its own address
 */
final readonly class RewriteUrl
{
    public const string LOCALE = 'url_locale';

    public function __construct(private ContextDirectory $contexts, private ApplicationDefinition $application) {}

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

        if (($path = $this->contexts->pathForHost($request->getHost())) && ($segments[0] ?? null) !== $path) {
            array_unshift($segments, $path);
        }

        // The site was called so once.
        if (($segments[0] ?? null) === '_') {
            $segments[0] = 'index';
        }

        $locale = $segments[1] ?? null;

        if ($locale !== null && Languages::exists($locale) && $this->isContextOrSite($segments[0])) {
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

    private function isContextOrSite(string $segment): bool
    {
        return $segment === 'index' || $this->contexts->locales($segment) !== null;
    }

    private function withoutIndex(Request $request): string
    {
        $root = $request->getSchemeAndHttpHost().Str::replaceFirst('/index.php', '', $request->getBasePath()).'/';

        return $root.($this->fromQuery($request) ?? ltrim(Str::after($request->getRequestUri(), '/index.php'), '/'));
    }

    /** E.g. "physics/article/view/12" from ?journal=physics&page=article&op=view&path[]=12, with the rest of the query. */
    private function fromQuery(Request $request): ?string
    {
        $query = $request->query();
        $context = $this->application->context()->query;
        $isPath = fn (mixed $part) => is_string($part) && $part !== '';

        if (trim($request->getPathInfo(), '/') !== '' || ! $isPath($query[$context] ?? null)) {
            return null;
        }

        $path = array_filter([$query[$context], $query['page'] ?? null, $query['op'] ?? null, ...Arr::wrap($query['path'] ?? [])], $isPath);
        $rest = Arr::query(Arr::except($query, [$context, 'page', 'op', 'path']));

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

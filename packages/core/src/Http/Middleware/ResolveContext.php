<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Support\LocalePreference;
use Symfony\Component\HttpFoundation\Response;

/** Makes the context of the URL the current one. Runs right after route binding. */
final readonly class ResolveContext
{
    public function __construct(private CurrentContext $current, private LocalePreference $locales) {}

    public function handle(Request $request, Closure $next): Response
    {
        $context = $request->route('context');

        $this->locales->useSiteLocale(fn () => Site::current()->primary_locale);
        $this->current->set($context instanceof Context ? $context : null);

        return $next($request);
    }
}

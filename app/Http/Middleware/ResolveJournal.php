<?php

namespace App\Http\Middleware;

use App\Models\Journal;
use App\Models\Site;
use App\Support\CurrentJournal;
use App\Support\LocalePreference;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Makes the journal of the URL the current one. Runs right after route binding. */
final readonly class ResolveJournal
{
    public function __construct(private CurrentJournal $current, private LocalePreference $locales) {}

    public function handle(Request $request, Closure $next): Response
    {
        $journal = $request->route('journal');

        $this->locales->useSiteLocale(fn () => Site::current()->primary_locale);
        $this->current->set($journal instanceof Journal ? $journal : null);

        return $next($request);
    }
}

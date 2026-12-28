<?php

namespace App\Http\Middleware;

use App\Enums\Role;
use App\Models\Journal;
use App\Routing\Page;
use App\Support\CurrentJournal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Who can see the public pages: everybody, unless the journal is not enabled,
 * which is for its people only, or wants readers to sign in.
 */
final readonly class AdmitReaders
{
    public function __construct(private CurrentJournal $journal) {}

    public function handle(Request $request, Closure $next): Response
    {
        $journal = $this->journal->get();

        if ($journal === null || ($journal->enabled && ! $journal->restrict_site_access)) {
            return $next($request);
        }

        if ($request->user() === null) {
            return $request->expectsJson() ? abort(401) : redirect()->guest(Page::of($journal, 'login'));
        }

        abort_unless($journal->enabled || $this->belongsTo($request, $journal), 403, __('site.journalNotEnabled'));

        return $next($request);
    }

    private function belongsTo(Request $request, Journal $journal): bool
    {
        $access = $request->user()->accessIn($journal);

        return $access->isSiteAdmin || $access->hasRole(...Role::cases());
    }
}

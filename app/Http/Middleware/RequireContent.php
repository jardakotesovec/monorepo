<?php

namespace App\Http\Middleware;

use App\Enums\PublishingMode;
use App\Support\CurrentJournal;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For issues and articles. Some journals use the application for their editorial work only and publish elsewhere.
 * Their editors still can look at them.
 */
final readonly class RequireContent
{
    public function __construct(private CurrentJournal $journal) {}

    public function handle(Request $request, Closure $next): Response
    {
        $journal = $this->journal->get();

        abort_if(
            $journal?->publishing_mode === PublishingMode::None && ! $request->user()?->can('viewUnpublished', $journal),
            403,
            __('site.contentNotOnline'),
        );

        return $next($request);
    }
}

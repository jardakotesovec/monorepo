<?php

namespace App\Http\Middleware;

use App\Http\Controllers\Site\CustomPageController;
use App\Models\Site;
use App\Support\CurrentJournal;
use App\Website\CustomPage;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows a page that managers wrote for the address of one of the application,
 * e.g. their own "about" or a search by another service. New ones cannot be
 * made, but journals have them.
 */
final readonly class PreferCustomPage
{
    public function __construct(private CurrentJournal $journal, private CustomPageController $pages) {}

    public function handle(Request $request, Closure $next): Response
    {
        $page = CustomPage::requested($request, $this->journal->get() ?? Site::current());

        return $page === null ? $next($request) : response($this->pages->show($page));
    }
}

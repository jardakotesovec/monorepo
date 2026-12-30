<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Http\Controllers\Site\CustomPageController;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\CustomPage;
use Symfony\Component\HttpFoundation\Response;

/**
 * Shows a page that managers wrote for the address of one of the application,
 * e.g. their own "about" or a search by another service. New ones cannot be
 * made, but contexts have them.
 */
final readonly class PreferCustomPage
{
    public function __construct(private CurrentContext $context, private CustomPageController $pages) {}

    public function handle(Request $request, Closure $next): Response
    {
        $page = CustomPage::requested($request, $this->context->get() ?? Site::current());

        return $page === null ? $next($request) : response($this->pages->show($page));
    }
}

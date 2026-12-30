<?php

namespace App\Http\Controllers\Site;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context;

/** Leads from addresses of version 2 to the pages that show the same now. */
final readonly class MovedController
{
    public function article(Context $context, string $operation, string $address, ?string $galley = null): RedirectResponse
    {
        // Supplementary files had ids of their own.
        return $this->to($context, 'article/'.($operation === 'viewSuppFile' ? 'downloadSuppFile' : 'view'), $address, $galley);
    }

    /** Beside an article there was more about it. All of that is on its page now. */
    public function aside(Request $request, Context $context): RedirectResponse
    {
        return $this->to($context, 'article/view', $request->route('address'));
    }

    public function issue(Request $request, Context $context): RedirectResponse
    {
        $galley = $request->route('galley');

        // The page of the issue, with its contents instead of its cover.
        return $this->to($context, 'issue/view', $request->route('address'), $galley === 'showToc' ? null : $galley);
    }

    /** A list of all authors, or the articles of one. */
    public function authors(Request $request, Context $context): RedirectResponse
    {
        $name = array_filter(
            array_map(fn (string $part) => $request->query($part), ['firstName', 'middleName', 'lastName']),
            fn (mixed $part) => is_string($part) && $part !== '',
        );

        return redirect()->to(url("$context->path/search").($name === [] ? '' : '?author='.rawurlencode(implode(' ', $name))), 301);
    }

    private function to(Context $context, string $page, ?string ...$path): RedirectResponse
    {
        return redirect()->to(url("$context->path/$page/".implode('/', array_map(rawurlencode(...), array_filter($path, filled(...))))), 301);
    }
}

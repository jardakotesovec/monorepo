<?php

namespace App\Http\Controllers\Site;

use App\Models\Journal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Leads from addresses of version 2 to the pages that show the same now. */
final readonly class MovedController
{
    public function article(Journal $journal, string $operation, string $address, ?string $galley = null): RedirectResponse
    {
        // Supplementary files had ids of their own.
        return $this->to($journal, 'article/'.($operation === 'viewSuppFile' ? 'downloadSuppFile' : 'view'), $address, $galley);
    }

    /** Beside an article there was more about it. All of that is on its page now. */
    public function aside(Request $request, Journal $journal): RedirectResponse
    {
        return $this->to($journal, 'article/view', $request->route('address'));
    }

    public function issue(Request $request, Journal $journal): RedirectResponse
    {
        $galley = $request->route('galley');

        // The page of the issue, with its contents instead of its cover.
        return $this->to($journal, 'issue/view', $request->route('address'), $galley === 'showToc' ? null : $galley);
    }

    /** A list of all authors, or the articles of one. */
    public function authors(Request $request, Journal $journal): RedirectResponse
    {
        $name = array_filter(
            array_map(fn (string $part) => $request->query($part), ['firstName', 'middleName', 'lastName']),
            fn (mixed $part) => is_string($part) && $part !== '',
        );

        return redirect()->to(url("$journal->path/search").($name === [] ? '' : '?author='.rawurlencode(implode(' ', $name))), 301);
    }

    private function to(Journal $journal, string $page, ?string ...$path): RedirectResponse
    {
        return redirect()->to(url("$journal->path/$page/".implode('/', array_map(rawurlencode(...), array_filter($path, filled(...))))), 301);
    }
}

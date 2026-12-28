<?php

namespace App\Http\Controllers\Site;

use App\Enums\NavigationMenuItemType;
use App\Models\Journal;
use App\Models\NavigationMenuItem;
use App\Models\Site;
use App\Website\CustomPage;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Pages that managers wrote. They can have any address that the application does not use. */
final readonly class CustomPageController
{
    public function journal(Request $request, Journal $journal): View
    {
        return $this->show(CustomPage::requested($request, $journal) ?? abort(404));
    }

    public function site(Request $request): View
    {
        return $this->show(CustomPage::requested($request, Site::current()) ?? abort(404));
    }

    /** Addresses with the id of the menu item, which do not change with its path. */
    public function ofItem(Journal $journal, NavigationMenuItem $navigationMenuItem): RedirectResponse
    {
        abort_unless($navigationMenuItem->builtInType() === NavigationMenuItemType::Custom && filled($navigationMenuItem->path), 404);

        return redirect()->to(url("$journal->path/$navigationMenuItem->path"));
    }

    public function show(CustomPage $page): View
    {
        return view('pages.text', [
            'head' => Head::page(e($page->title))->description($page->content),
            'title' => $page->title,
            'text' => $page->content,
        ]);
    }
}

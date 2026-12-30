<?php

namespace Pkp\Core\Http\Controllers\Site;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\CustomPage;
use Pkp\Core\Website\Head;

/** Pages that managers wrote. They can have any address that the application does not use. */
final readonly class CustomPageController
{
    public function context(Request $request, Context $context): View
    {
        return $this->show(CustomPage::requested($request, $context) ?? abort(404));
    }

    public function site(Request $request): View
    {
        return $this->show(CustomPage::requested($request, Site::current()) ?? abort(404));
    }

    /** Addresses with the id of the menu item, which do not change with its path. */
    public function ofItem(Context $context, NavigationMenuItem $navigationMenuItem): RedirectResponse
    {
        abort_unless($navigationMenuItem->builtInType() === NavigationMenuItemType::Custom && filled($navigationMenuItem->path), 404);

        return redirect()->to(url("$context->path/$navigationMenuItem->path"));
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

<?php

namespace App\Http\Controllers\Site;

use App\Events\ContentViewed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Http\Middleware\RewriteUrl;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Blocks\Blocks;
use Pkp\Core\Website\Blocks\ShownBlock;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\Themes;

/** The home page of a press and that of the site. */
final readonly class HomeController
{
    public function __construct(private Blocks $blocks, private Themes $themes) {}

    public function context(Press $press): View
    {
        event(ContentViewed::homepage($press));

        return view('pages.home', [
            'head' => Head::home($press->name)
                ->description($press->search_description->best() ?? $press->description)
                ->canonical(fn () => url($press->path)),
            'name' => $press->name,
            'blocks' => $this->blocksOf($press),
        ]);
    }

    public function site(Request $request): View|RedirectResponse
    {
        $site = Site::current();

        if (($press = $site->landingContext()) !== null) {
            return redirect()->to(url($press->path));
        }

        if ($request->user()?->isSiteAdmin() && Press::query()->where('enabled', true)->doesntExist()) {
            return redirect()->to(url('index/admin/contexts'));
        }

        // The languages of the site have addresses below /index, the home page itself is at the root.
        if ($request->path() === 'index' && $request->attributes->get(RewriteUrl::LOCALE) === null) {
            return redirect()->to('/', 301);
        }

        return view('pages.home', [
            'head' => Head::home($site->name())->description($site->about)->canonical(fn () => url('/')),
            'name' => $site->name(),
            'blocks' => $this->blocksOf($site),
        ]);
    }

    /** @return list<ShownBlock> */
    private function blocksOf(Press|Site $owner): array
    {
        return $this->blocks->homepage($this->themes->of($owner)->contents()->homeBlocks, $owner);
    }
}

<?php

namespace App\Http\Controllers\Site;

use App\Events\ContentViewed;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Http\Middleware\RewriteUrl;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Blocks\Blocks;
use Pkp\Core\Website\Blocks\ShownBlock;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\Themes;

/** The home page of a server and that of the site. */
final readonly class HomeController
{
    public function __construct(private Blocks $blocks, private Themes $themes) {}

    public function context(Server $server): View
    {
        event(ContentViewed::homepage($server));

        return view('pages.home', [
            'head' => Head::home($server->name)
                ->description($server->search_description->best() ?? $server->description)
                ->canonical(fn () => url($server->path)),
            'name' => $server->name,
            'blocks' => $this->blocksOf($server),
        ]);
    }

    public function site(Request $request): View|RedirectResponse
    {
        $site = Site::current();

        if (($server = $site->landingContext()) !== null) {
            return redirect()->to(url($server->path));
        }

        if ($request->user()?->isSiteAdmin() && Server::query()->where('enabled', true)->doesntExist()) {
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
    private function blocksOf(Server|Site $owner): array
    {
        return $this->blocks->homepage($this->themes->of($owner)->contents()->homeBlocks, $owner);
    }
}

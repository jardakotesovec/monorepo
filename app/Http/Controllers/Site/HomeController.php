<?php

namespace App\Http\Controllers\Site;

use App\Events\ContentViewed;
use App\Http\Middleware\RewriteUrl;
use App\Models\Journal;
use App\Models\Site;
use App\Website\Blocks\Blocks;
use App\Website\Blocks\ShownBlock;
use App\Website\Head;
use App\Website\Themes;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The home page of a journal and that of the site. */
final readonly class HomeController
{
    public function __construct(private Blocks $blocks, private Themes $themes) {}

    public function journal(Journal $journal): View
    {
        event(ContentViewed::homepage($journal));

        return view('pages.home', [
            'head' => Head::home($journal->name)
                ->description($journal->search_description->best() ?? $journal->description)
                ->canonical(fn () => url($journal->path)),
            'name' => $journal->name,
            'blocks' => $this->blocksOf($journal),
        ]);
    }

    public function site(Request $request): View|RedirectResponse
    {
        $site = Site::current();

        if (($journal = $site->landingJournal()) !== null) {
            return redirect()->to(url($journal->path));
        }

        if ($request->user()?->isSiteAdmin() && Journal::query()->where('enabled', true)->doesntExist()) {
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
    private function blocksOf(Journal|Site $owner): array
    {
        return $this->blocks->homepage($this->themes->of($owner)->option('homepage_blocks'), $owner);
    }
}

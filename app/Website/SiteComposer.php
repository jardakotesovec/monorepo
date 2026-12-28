<?php

namespace App\Website;

use App\Auth\Impersonation;
use App\Auth\StartPage;
use App\Files\PublicFiles;
use App\Models\Journal;
use App\Models\Site;
use App\Queries\NotificationList;
use App\Support\CurrentJournal;
use App\Website\Blocks\Blocks;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Gives the layouts and their parts the variable `$frame`: the journal, its
 * menus, the reader, the languages, the blocks at the bottom. It is loaded once
 * for a page.
 */
final readonly class SiteComposer
{
    /** The views that get it. A theme that needs it elsewhere passes it on. */
    public const array VIEWS = [
        'components.layout.index', 'components.layout.galley', 'components.layout.system', 'components.layout.head',
        'components.header.*', 'components.menu.*', 'components.footer.*',
    ];

    public function __construct(
        private CurrentJournal $journal,
        private Request $request,
        private Factory $auth,
        private Impersonation $impersonation,
        private Menu $menu,
        private PageLanguages $languages,
        private PublicFiles $files,
        private Blocks $blocks,
    ) {}

    public function compose(View $view): void
    {
        if (! $this->request->attributes->has(Frame::class)) {
            $this->request->attributes->set(Frame::class, $this->load());
        }

        $view->with('frame', $this->request->attributes->get(Frame::class));
    }

    private function load(): Frame
    {
        $journal = $this->journal->get();
        $owner = $journal ?? Site::current();
        $reader = $this->auth->guard('web')->user();
        $isHome = $this->request->routeIs('journal.home', 'site.home');

        return new Frame(
            owner: $owner,
            name: $journal === null ? $owner->name() : (string) $journal->name,
            homeUrl: $journal === null ? url('/') : url($journal->path),
            searchUrl: url(($journal->path ?? 'index').'/search'),
            description: $journal === null ? $owner->about : $journal->description,
            logo: $this->image($owner, $journal === null ? 'page_header_title_image' : 'page_header_logo_image'),
            homepageImage: $journal !== null && $isHome ? $this->image($journal, 'homepage_image') : null,
            favicon: $journal === null ? null : $this->image($journal, 'favicon'),
            styleSheets: $this->styleSheets($journal),
            menus: $this->menu->all($owner, $reader),
            reader: $reader,
            isImpersonated: $reader !== null && $this->impersonation->impersonatorId() !== null,
            unreadNotifications: $this->showsNotifications($journal) ? new NotificationList($reader)->countUnread() : 0,
            languages: $this->languages->ofThisPage($owner),
            sidebar: $this->blocks->sidebar($owner, $reader),
            isHome: $isHome,
            address: url($this->request->path()),
        );
    }

    /** @return list<string> addresses. That of the site is for all of its journals, which can change it with their own. */
    private function styleSheets(?Journal $journal): array
    {
        return collect([Site::current(), $journal])->filter()
            ->map(fn (Journal|Site $owner) => $this->files->describe($owner, $owner->style_sheet)['url'] ?? null)
            ->filter()->values()->all();
    }

    /** @return array<string, mixed>|null */
    private function image(Journal|Site $owner, string $field): ?array
    {
        return $this->files->describe($owner, $owner->getAttribute($field)->best());
    }

    /** For those who have a dashboard, where they can read them. */
    private function showsNotifications(?Journal $journal): bool
    {
        $reader = $this->auth->guard('web')->user();

        if ($journal === null) {
            return $reader?->isSiteAdmin() ?? false;
        }

        return $reader !== null && StartPage::dashboard($reader, $journal) !== null;
    }
}

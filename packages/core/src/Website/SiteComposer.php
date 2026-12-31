<?php

namespace Pkp\Core\Website;

use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Auth\StartPage;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\NotificationList;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Blocks\Blocks;

/**
 * Gives the layouts and their parts the variable `$frame`: the context, its
 * menus, the reader, the languages, the blocks at the bottom. It is loaded once
 * for a page.
 */
final readonly class SiteComposer
{
    /** The views that get it. A theme that needs it elsewhere passes it on. */
    public const array VIEWS = [
        'pages.home', 'components.layout.index', 'components.layout.galley', 'components.layout.system', 'components.layout.head',
        'components.header.*', 'components.menu.*', 'components.footer.*',
    ];

    public function __construct(
        private CurrentContext $context,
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
        $context = $this->context->get();
        $owner = $context ?? Site::current();
        $reader = $this->auth->guard('web')->user();
        $isHome = $this->request->routeIs('context.home', 'site.home');

        return new Frame(
            owner: $owner,
            name: $context === null ? $owner->name() : (string) $context->name,
            homeUrl: $context === null ? url('/') : url($context->path),
            searchUrl: Route::has('context.search') ? url(($context->path ?? 'index').'/search') : null,
            description: $context === null ? $owner->about : $context->description,
            logo: $this->image($owner, $context === null ? 'page_header_title_image' : 'page_header_logo_image'),
            homepageImage: $context === null ? null : $this->image($context, 'homepage_image'),
            favicon: $context === null ? null : $this->image($context, 'favicon'),
            styleSheets: $this->styleSheets($context),
            menus: $this->menu->all($owner, $reader),
            reader: $reader,
            isImpersonated: $reader !== null && $this->impersonation->impersonatorId() !== null,
            unreadNotifications: $this->showsNotifications($context) ? new NotificationList($reader)->countUnread() : null,
            languages: $this->languages->ofThisPage($owner),
            sidebar: $this->blocks->sidebar($owner, $reader),
            isHome: $isHome,
            address: url($this->request->path()),
        );
    }

    /** @return list<string> addresses. That of the site is for all of its contexts, which can change it with their own. */
    private function styleSheets(?Context $context): array
    {
        return collect([Site::current(), $context])->filter()
            ->map(fn (Context|Site $owner) => $this->files->describe($owner, $owner->style_sheet)['url'] ?? null)
            ->filter()->values()->all();
    }

    /** @return array<string, mixed>|null */
    private function image(Context|Site $owner, string $field): ?array
    {
        return $this->files->describe($owner, $owner->getAttribute($field)->best());
    }

    /** For those who have a dashboard, where they can read them. */
    private function showsNotifications(?Context $context): bool
    {
        $reader = $this->auth->guard('web')->user();

        if ($context === null) {
            return $reader?->isSiteAdmin() ?? false;
        }

        return $reader !== null && StartPage::dashboard($reader, $context) !== null;
    }
}

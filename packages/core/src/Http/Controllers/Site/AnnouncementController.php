<?php

namespace Pkp\Core\Http\Controllers\Site;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\AnnouncementList;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Head;

/** What a context or the site announces, if this is switched on. */
final readonly class AnnouncementController
{
    private const int PER_PAGE_OF_SITE = 25;

    public function __construct(private CurrentContext $context, private AnnouncementList $announcements, private PublicFiles $files) {}

    public function index(): View
    {
        $owner = $this->owner();
        $announcements = $this->announcements->forReaders($owner)->paginate($this->context->get()->items_per_page ?? self::PER_PAGE_OF_SITE);
        $page = $announcements->currentPage();
        abort_if($page > $announcements->lastPage(), 404);
        $announcements->each(fn (Announcement $announcement) => $announcement->setRelation('context', $this->context->get()));
        $introduction = $page === 1 ? $owner->announcements_introduction : null;
        $files = $this->files->in(Announcement::IMAGE_FOLDER);
        $url = fn (int $page) => url($this->path()).($page > 1 ? "?page=$page" : '');

        return view('pages.announcements', [
            'head' => Head::page(__('announcement.announcements'))
                ->description($introduction)
                ->pageNumber($page)
                ->canonical(fn () => $url($page)),
            'introduction' => $introduction,
            'announcements' => $announcements,
            'images' => $announcements->getCollection()->mapWithKeys(fn (Announcement $announcement) => [$announcement->id => $files->describe($owner, $announcement->image)])->all(),
            'url' => $url,
        ]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        $owner = $this->owner();
        $announcement = $this->announcements->of($owner)->findOrFail((int) $request->route('id'))->setRelation('context', $this->context->get());
        $isPublic = $announcement->isActive() && $announcement->date_posted->isPast();

        if (! $isPublic && ! $request->user()?->can('view', $announcement)) {
            // It was public once, and the address may be in an email.
            return $announcement->isActive() ? abort(404) : redirect()->to(url($this->path()));
        }

        $image = $this->files->in(Announcement::IMAGE_FOLDER)->describe($owner, $announcement->image);
        $head = Head::page(e($announcement->title))
            ->description($announcement->description_short->isEmpty() ? $announcement->description : $announcement->description_short)
            ->type('article')
            ->image($image['url'] ?? null, $image['altText'] ?? null);

        return view('pages.announcement', [
            'head' => $isPublic ? $head : $head->noIndex(),
            'announcement' => $announcement,
            'image' => $image,
            'listUrl' => url($this->path()),
        ]);
    }

    private function owner(): Context|Site
    {
        $owner = $this->context->get() ?? Site::current();
        abort_unless($owner->enable_announcements, 404);

        return $owner;
    }

    private function path(): string
    {
        return ($this->context->get()->path ?? 'index').'/announcement';
    }
}

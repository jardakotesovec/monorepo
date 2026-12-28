<?php

namespace App\Http\Controllers\Site;

use App\Files\PublicFiles;
use App\Models\Announcement;
use App\Models\Journal;
use App\Models\Site;
use App\Queries\AnnouncementList;
use App\Support\CurrentJournal;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** What a journal or the site announces, if this is switched on. */
final readonly class AnnouncementController
{
    private const int PER_PAGE_OF_SITE = 25;

    public function __construct(private CurrentJournal $journal, private AnnouncementList $announcements, private PublicFiles $files) {}

    public function index(): View
    {
        $owner = $this->owner();
        $announcements = $this->announcements->forReaders($owner)->paginate($this->journal->get()->items_per_page ?? self::PER_PAGE_OF_SITE);
        $page = $announcements->currentPage();
        abort_if($page > $announcements->lastPage(), 404);
        $announcements->each(fn (Announcement $announcement) => $announcement->setRelation('journal', $this->journal->get()));
        $introduction = $page === 1 ? $owner->announcements_introduction : null;
        $url = fn (int $page) => url($this->path()).($page > 1 ? "?page=$page" : '');

        return view('pages.announcements', [
            'head' => Head::page(__('announcement.announcements'))
                ->description($introduction)
                ->pageNumber($page)
                ->canonical(fn () => $url($page)),
            'introduction' => $introduction,
            'announcements' => $announcements,
            'url' => $url,
        ]);
    }

    public function show(Request $request): View|RedirectResponse
    {
        $owner = $this->owner();
        $announcement = $this->announcements->of($owner)->findOrFail((int) $request->route('id'))->setRelation('journal', $this->journal->get());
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

    private function owner(): Journal|Site
    {
        $owner = $this->journal->get() ?? Site::current();
        abort_unless($owner->enable_announcements, 404);

        return $owner;
    }

    private function path(): string
    {
        return ($this->journal->get()->path ?? 'index').'/announcement';
    }
}

<?php

namespace App\Http\Controllers\Site;

use App\Catalog\Covers;
use App\Enums\WorkType;
use App\Events\ContentViewed;
use App\Http\Controllers\Site\Concerns\FindsBooks;
use App\Queries\Books;
use App\Website\BookFiles;
use App\Website\BookHead;
use App\Website\FormatDetails;
use App\Website\SeriesLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Queries\DownloadsByMonth;
use Pkp\Core\Routing\Page;
use Pkp\Core\Website\Blocks\WorkBlocks;
use Pkp\Core\Website\Themes;

/** The page of a book: abstract, chapters and the formats in which it can be had. */
final readonly class BookController
{
    use FindsBooks;

    public function __construct(
        private Books $books,
        private DownloadsByMonth $downloads,
        private BookFiles $files,
        private BookHead $head,
        private Covers $covers,
        private FormatDetails $details,
        private WorkBlocks $blocks,
        private Themes $themes,
    ) {}

    public function show(Request $request, Press $press): View|RedirectResponse
    {
        $publication = $this->findBook($request, $press);
        $address = $publication->url();

        // A book has one address, whatever others lead to it.
        if ($request->route('publication') === null && $publication->isPublished() && $request->route('address') !== basename($address)) {
            return redirect()->to($address);
        }

        $book = $this->books->page($publication);
        event(ContentViewed::book($press, $publication));
        $contents = $this->themes->of($press)->contents();
        $formats = $this->files->formats($publication);

        return view('pages.book', [
            'head' => $this->head->of($book),
            'context' => $press,
            'book' => $book,
            'publication' => $publication,
            'series' => $publication->section === null ? null : SeriesLink::to($press, $publication->section),
            'cover' => $this->covers->small($press, $publication),
            'files' => $this->files->links($publication),
            'filesOfChapters' => $publication->chapters->mapWithKeys(fn ($chapter) => [$chapter->id => $this->files->links($publication, $chapter->id)]),
            'formats' => $formats,
            'details' => $this->details->of($formats, $press),
            'sidebar' => $this->blocks->of($contents->sidebarMetadata, $book),
            'downloads' => $contents->showsUsage && $book->firstPublished !== null ? $this->downloads->of($book->submission, $book->firstPublished) : null,
            'editors' => $this->editorsOf($publication),
            // The first one tells only its day, later ones both.
            'isUpdate' => $book->versions->isNotEmpty() && ! $publication->is($book->versions->last()),
            'workflowUrl' => Page::workflow($publication->submission, $request->user()),
        ]);
    }

    /** @return Collection<int, Contributor> those of an edited volume, which are named in place of who wrote the chapters */
    private function editorsOf(Publication $publication): Collection
    {
        return $publication->submission->getAttribute('work_type') === WorkType::EditedVolume
            ? $publication->contributors->toBase()->filter(fn (Contributor $contributor) => $contributor->roles->contains('contributor_role_identifier', ContributorRoleType::Editor))->values()
            : collect();
    }
}

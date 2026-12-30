<?php

namespace App\Http\Controllers\Site;

use App\Catalog\Covers;
use App\Events\ContentViewed;
use App\Http\Controllers\Site\Concerns\FindsBooks;
use App\Queries\Chapters;
use App\Website\BookFiles;
use App\Website\ChapterHead;
use App\Website\SeriesLink;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Routing\Page;

/** The page of a chapter, if the editors want one, or it has a DOI, which leads here. */
final readonly class ChapterController
{
    use FindsBooks;

    public function __construct(private Chapters $chapters, private BookFiles $files, private Covers $covers, private ChapterHead $head) {}

    public function show(Request $request, Press $press): View
    {
        $publication = $this->findBook($request, $press);
        $chapter = $this->chapters->find($publication, (int) $request->route('chapter')) ?? abort(404);
        $page = $this->chapters->page($chapter);
        event(ContentViewed::chapter($press, $publication, $chapter));

        return view('pages.chapter', [
            'head' => $this->head->of($page),
            'context' => $press,
            'page' => $page,
            'chapter' => $chapter,
            'book' => $page->book,
            'publication' => $publication,
            'series' => $publication->section === null ? null : SeriesLink::to($press, $publication->section),
            'cover' => $this->covers->small($press, $publication),
            'files' => $this->files->links($publication, $chapter->id),
            'workflowUrl' => Page::workflow($publication->submission, $request->user()),
        ]);
    }
}

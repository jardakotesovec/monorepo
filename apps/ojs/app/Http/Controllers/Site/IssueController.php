<?php

namespace App\Http\Controllers\Site;

use App\Events\ContentViewed;
use App\Models\Issue;
use App\Queries\IssueList;
use App\Website\IssuePresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Website\Head;

/** The issues of a journal and their tables of contents. */
final readonly class IssueController
{
    public function __construct(
        private IssuePresenter $presenter,
        private IssueList $issues,
        private PublicFiles $files,
    ) {}

    /** Leads to the page of the current issue, which stays the same when a new one comes. */
    public function current(Journal $journal): RedirectResponse|View
    {
        $issue = $journal->currentIssue?->setRelation('context', $journal);

        return $issue?->published
            ? redirect()->to($issue->url())
            : view('pages.no-issue', [
                'head' => Head::page(__('current.noCurrentIssue'))->noIndex(),
                'archiveUrl' => url("$journal->path/issue/archive"),
            ]);
    }

    public function show(Request $request, Journal $journal, string $address): View
    {
        $issue = $journal->issues()->whereUrlId($address)->with('doi', 'galleys')->firstOrFail()->setRelation('context', $journal);
        abort_unless($issue->published || $request->user()?->can('view', $issue), 404);

        event(ContentViewed::issue($journal, $issue));
        $contents = $this->presenter->data($issue, preview: ! $issue->published);
        $head = Head::page(e($issue->identification()))
            ->description($issue->description)
            ->canonical(fn () => $issue->url())
            ->image($contents['cover']['url'] ?? null, $contents['cover']['altText'] ?? null);

        return view('pages.issue', [
            'head' => $issue->published ? $head : $head->noIndex(),
            'contents' => $contents,
            'isPreview' => ! $issue->published,
        ]);
    }

    public function archive(Journal $journal, int $page = 1): View
    {
        $issues = $this->issues->of($journal, published: true)->paginate($journal->items_per_page, page: $page);
        abort_if($page > $issues->lastPage(), 404);
        $issues->each(fn (Issue $issue) => $issue->setRelation('context', $journal));
        $url = fn (int $page) => url("$journal->path/issue/archive".($page > 1 ? "/$page" : ''));

        return view('pages.issues', [
            'head' => Head::page(__('archive.archives'))->pageNumber($page)->canonical(fn () => $url($page)),
            'issues' => $issues,
            'covers' => $issues->mapWithKeys(fn (Issue $issue) => [$issue->id => $this->files->describe($journal, $issue->cover())])->all(),
            'journalName' => (string) $journal->name,
            'url' => $url,
        ]);
    }
}

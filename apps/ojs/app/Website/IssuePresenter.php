<?php

namespace App\Website;

use App\Models\Issue;
use App\Queries\IssueContents;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Website\Themes;

/** Loads all that `<x-issue-toc>` shows of an issue. */
final readonly class IssuePresenter
{
    public function __construct(
        private IssueContents $contents,
        private GalleyLinks $galleys,
        private PublicFiles $files,
        private Themes $themes,
    ) {}

    /**
     * @param  Issue  $issue  with its journal
     * @param  bool  $preview  of an issue that is not published
     * @return array<string, mixed> the props of the component
     */
    public function data(Issue $issue, bool $preview = false): array
    {
        $issue->loadMissing('galleys.file', 'doi');
        $shown = $this->themes->of($issue->context)->contents();
        $sections = $this->contents->forReaders($issue, $preview);
        $articles = $sections->flatMap->articles;

        if ($shown->fullTextsInLists) {
            $articles->first()?->newCollection($articles->all())->loadMissing(GalleyLinks::WITH);
        }

        return [
            'issue' => $issue,
            'sections' => $sections,
            'cover' => $this->files->describe($issue->context, $issue->cover()),
            'issueGalleys' => $this->galleys->ofIssue($issue),
            // Data sets and the like are on the page of the article.
            'articleGalleys' => $shown->fullTextsInLists
                ? array_map(
                    fn (array $galleys) => array_values(array_filter($galleys, fn (GalleyLink $galley) => ! $galley->isSupplementary)),
                    $this->galleys->ofArticles($issue->context, $articles),
                )
                : [],
            'articleCovers' => $shown->coversInLists
                ? $articles->mapWithKeys(fn ($article) => [$article->id => $this->files->describe($issue->context, $article->cover())])->filter()->all()
                : [],
        ];
    }
}

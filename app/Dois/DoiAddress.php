<?php

namespace App\Dois;

use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;

/**
 * Where a DOI leads to, as an agency is told. Readers from everywhere follow
 * these addresses, so there is no language in them.
 */
final readonly class DoiAddress
{
    public function __construct(private Journal $journal) {}

    /** The page of the version if it has a DOI of its own. Otherwise that of the article, which shows the current one. */
    public function ofArticle(Publication $version): string
    {
        return $this->page('article/view/'.$this->path($version));
    }

    public function ofGalley(Publication $version, Galley $galley): string
    {
        return $this->page('article/view/'.$this->path($version).'/'.$galley->urlId());
    }

    /** The file itself. */
    public function ofFile(Publication $version, Galley $galley): string
    {
        return $this->page('article/download/'.$this->path($version).'/'.$galley->urlId());
    }

    public function ofIssue(Issue $issue): string
    {
        return $this->page("issue/view/{$issue->urlId()}");
    }

    /** All reviews of an article are on one page. */
    public function ofReview(Publication $version, ReviewAssignment $review): string
    {
        return $this->ofReviews($version)."&reviewId=$review->id";
    }

    public function ofReviews(Publication $version): string
    {
        return $this->ofArticle($version).'?tab=peer-review-record';
    }

    /** @param string $path e.g. "about" */
    public function page(string $path = ''): string
    {
        return url()->forAnyLanguage(fn () => url(rtrim("{$this->journal->path}/$path", '/')));
    }

    private function path(Publication $version): string
    {
        return $this->journal->doi_versioning
            ? "$version->submission_id/version/$version->id"
            : (string) ($version->url_path ?: $version->submission_id);
    }
}

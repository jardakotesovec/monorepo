<?php

namespace App\Queries;

use App\Dois\DoiSettings;
use App\Enums\CategoryOrder;
use App\Enums\PublicationStatus;
use App\Models\Category;
use App\Models\Doi;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Queries\Concerns\QueriesFields;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;

/** Articles as readers find them: each once, with its current version. */
final class Articles
{
    use QueriesFields;

    /** What lists of articles show. Load it with the query. */
    public const array SUMMARY = ['submission.journal', 'issue', 'section', 'contributors.roles', 'galleys.submissionFile.genre'];

    private const array PAGE = [
        'issue', 'section', 'categories', 'termRows', 'citations', 'dataCitations', 'doi',
        'contributors.affiliations', 'contributors.roles', 'contributors.creditRoles',
        'galleys.submissionFile.genre', 'galleys.submissionFile.file', 'galleys.doi',
    ];

    /**
     * Current versions that are online.
     *
     * @return Builder<Publication>
     */
    public function online(): Builder
    {
        return Publication::query()
            ->where('publications.status', PublicationStatus::Published)
            ->whereHas('submission', fn (Builder $submission) => $submission->whereColumn('submissions.current_publication_id', 'publications.publication_id'));
    }

    /**
     * Those of an issue, also the ones that wait for it. Of each article the
     * version that is current when the issue is published: a newer one that
     * nobody has scheduled does not keep it out.
     *
     * @return Builder<Publication>
     */
    public function inIssues(): Builder
    {
        $rank = fn (string $table) => implode(', ', Publication::versionRankSql($table));
        $later = Publication::query()->toBase()->from('publications', 'later')
            ->whereColumn('later.submission_id', 'publications.submission_id')
            ->where(fn (QueryBuilder $later) => $later
                ->where('later.status', PublicationStatus::Published)
                ->orWhere(fn (QueryBuilder $later) => $later
                    ->where('later.status', PublicationStatus::Scheduled)
                    ->whereColumn('later.issue_id', 'publications.issue_id')))
            ->whereRaw("({$rank('later')}) > ({$rank('publications')})");

        return Publication::query()
            ->whereNotNull('publications.issue_id')
            ->whereIn('publications.status', [PublicationStatus::Published, PublicationStatus::Scheduled])
            ->whereNotExists($later);
    }

    /**
     * The newest first.
     *
     * @param  Journal|null  $journal  or of all journals that everybody can see
     * @return Builder<Publication>
     */
    public function latest(?Journal $journal = null): Builder
    {
        return $this->online()
            ->whereHas('submission', fn (Builder $submission) => $journal === null
                ? $submission->whereHas('journal', fn (Builder $journal) => $journal->openToEverybody())
                : $submission->where('context_id', $journal->id))
            ->with(self::SUMMARY)
            ->orderByDesc('publications.date_published')
            ->orderByDesc('publication_id');
    }

    /** @return Builder<Publication> in the order that the editors chose for this category */
    public function inCategory(Category $category): Builder
    {
        $order = $category->sort_option;
        $direction = in_array($order, [CategoryOrder::TitleAsc, CategoryOrder::PublicationDateAsc], true) ? 'asc' : 'desc';
        $query = $this->online()
            ->whereHas('categories', fn (Builder $categories) => $categories->whereKey($category->id))
            ->with(self::SUMMARY);

        in_array($order, [CategoryOrder::TitleAsc, CategoryOrder::TitleDesc], true)
            ? $this->orderByField($query, 'title', $direction)
            : $query->orderBy('publications.date_published', $direction);

        return $query->orderBy('publication_id', $direction);
    }

    /**
     * One version by the address of the article. Whether it is published, or this
     * reader may see it before, is for the caller to ask.
     *
     * @param  string  $address  the id of the submission, or the path of one of its versions
     * @param  int|null  $version  id of the publication; the current one if null
     */
    public function find(Journal $journal, string $address, ?int $version = null): ?Publication
    {
        $submission = $journal->submissions()->getQuery()
            ->when(
                ctype_digit($address),
                fn (Builder $query) => $query->where('submission_id', substr($address, 0, 9)),
                fn (Builder $query) => $query->whereHas('publications', fn (Builder $versions) => $versions->where('url_path', $address)),
            )
            ->latest('submission_id')
            ->first()?->setRelation('journal', $journal);

        if ($submission === null) {
            return null;
        }

        $submission->loadVersions();

        return $version === null ? $submission->currentPublication : $submission->publications->find($version);
    }

    /** All that the page of this version shows. */
    public function page(Publication $publication): ArticlePage
    {
        $publication->loadMissing(self::PAGE);
        $submission = $publication->submission->loadMissing('funders', 'journal')->loadVersions();
        $versions = Publication::query()
            ->where('submission_id', $submission->id)
            ->where('status', PublicationStatus::Published)
            ->withCount(['userComments' => fn (Builder $comments) => $comments->where('is_approved', true)])
            ->with('doi')
            ->versionOrder()
            ->get()
            ->each->setRelation('submission', $submission)
            ->reverse()->values();

        $galleys = $publication->galleys->filter->isListed();

        return new ArticlePage(
            publication: $publication,
            submission: $submission,
            issue: $this->issueForReaders($publication),
            galleys: $galleys->reject->isSupplementary()->values(),
            supplementaryGalleys: $galleys->filter->isSupplementary()->values(),
            doi: $publication->doi ?? $this->doiOfOtherVersion($submission, $publication, $versions),
            versions: $versions,
            firstPublished: $versions->min('date_published'),
        );
    }

    /** An article can be online before its issue. */
    private function issueForReaders(Publication $publication): ?Issue
    {
        return $publication->issue?->published || ! $publication->isPublished() ? $publication->issue : null;
    }

    /** @param Collection<int, Publication> $versions */
    private function doiOfOtherVersion(Submission $submission, Publication $publication, Collection $versions): ?Doi
    {
        $settings = new DoiSettings($submission->journal);

        return $versions->first(fn (Publication $version) => $version->doi !== null
            && $settings->family($version) === $settings->family($publication))?->doi;
    }
}

<?php

namespace App\Queries;

use App\Models\Issue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Queries\Works;
use Pkp\Galleys\Galley;

/** Articles as readers find them: each once, with its current version. */
final class Articles
{
    /** What lists of articles show. Load it with the query. */
    public const array SUMMARY = ['submission.context', 'issue', 'section', 'contributors.roles', 'galleys.submissionFile.genre'];

    private const array PAGE = [
        'issue', 'section', 'termRows', 'citations', 'dataCitations', 'doi',
        'contributors.affiliations', 'contributors.roles', 'contributors.creditRoles',
        'galleys.submissionFile.genre', 'galleys.submissionFile.file', 'galleys.doi',
    ];

    public function __construct(private readonly Works $works) {}

    /** @return Builder<Publication> current versions that are online */
    public function online(): Builder
    {
        return $this->works->online();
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
        return $this->works->latest($journal)->with(self::SUMMARY);
    }

    /**
     * Those that are not in an issue which readers can find them in.
     *
     * @param  Builder<Publication>  $articles
     * @return Builder<Publication>
     */
    public function outsideIssues(Builder $articles): Builder
    {
        return $articles->whereDoesntHave('issue', fn (Builder $issue) => $issue->where('published', true));
    }

    /** @return Builder<Publication> in the order that the editors chose for this category */
    public function inCategory(Category $category): Builder
    {
        return $this->works->ordered($this->works->inCategory($category), $category->sort_option)->with(self::SUMMARY);
    }

    /** One version by the address of the article, see Works::find(). */
    public function find(Journal $journal, string $address, ?int $version = null): ?Publication
    {
        return $this->works->find($journal, $address, $version);
    }

    /** All that the page of this version shows. */
    public function page(Publication $publication): WorkPage
    {
        return $this->works->page($publication, self::PAGE);
    }

    /** The issue as readers may know it: an article can be online before its issue. */
    public static function issueOf(Publication $publication): ?Issue
    {
        return $publication->issue?->published || ! $publication->isPublished() ? $publication->issue : null;
    }

    /** @return Collection<int, Galley> the article itself, without data sets and the like */
    public static function textsOf(Publication $publication): Collection
    {
        return $publication->galleys->filter(fn (Galley $galley) => $galley->isListed() && ! $galley->isSupplementary())->values();
    }
}

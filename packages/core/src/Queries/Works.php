<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Enums\CategoryOrder;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\Concerns\QueriesFields;

/**
 * What was published, as readers find it: each work once, with its current
 * version. What the pages of an application show with it, it loads itself.
 */
final class Works
{
    use QueriesFields;

    /**
     * Current versions that are online.
     *
     * @param  Context|null  $context  only of this one. As a condition of its own it takes twice as long
     * @return Builder<Publication>
     */
    public function online(?Context $context = null): Builder
    {
        return Publication::query()
            ->where('publications.status', PublicationStatus::Published)
            ->whereHas('submission', fn (Builder $submission) => $submission
                ->whereColumn('submissions.current_publication_id', 'publications.publication_id')
                ->when($context, fn (Builder $submission) => $submission->where('submissions.context_id', $context->id)));
    }

    /**
     * The newest first.
     *
     * @param  Context|null  $context  or of all contexts that everybody can see
     * @return Builder<Publication>
     */
    public function latest(?Context $context = null): Builder
    {
        return $this->online($context)
            ->when($context === null, fn (Builder $works) => $works->whereHas('submission.context', fn (Builder $context) => $context->openToEverybody()))
            ->orderByDesc('publications.date_published')
            ->orderByDesc('publication_id');
    }

    /** @return Builder<Publication> in no order yet */
    public function inCategory(Category $category): Builder
    {
        return $this->online()->whereHas('categories', fn (Builder $categories) => $categories->whereKey($category->id));
    }

    /**
     * @param  Builder<Publication>  $query
     * @return Builder<Publication>
     */
    public function ordered(Builder $query, CategoryOrder $order): Builder
    {
        $direction = in_array($order, [CategoryOrder::TitleAsc, CategoryOrder::PublicationDateAsc], true) ? 'asc' : 'desc';

        in_array($order, [CategoryOrder::TitleAsc, CategoryOrder::TitleDesc], true)
            ? $this->orderByField($query, 'title', $direction)
            : $query->orderBy('publications.date_published', $direction);

        return $query->orderBy('publication_id', $direction);
    }

    /**
     * One version by the address of the work. Whether it is published, or this
     * reader may see it before, is for the caller to ask.
     *
     * @param  string  $address  the id of the submission, or the path of one of its versions
     * @param  int|null  $version  id of the publication; the current one if null
     */
    public function find(Context $context, string $address, ?int $version = null): ?Publication
    {
        $submission = $context->submissions()->getQuery()
            ->when(
                ctype_digit($address),
                fn (Builder $query) => $query->where('submission_id', substr($address, 0, 9)),
                fn (Builder $query) => $query->whereHas('publications', fn (Builder $versions) => $versions->where('url_path', $address)),
            )
            ->latest('submission_id')
            ->first()?->setRelation('context', $context);

        if ($submission === null) {
            return null;
        }

        $submission->loadVersions();

        return $version === null ? $submission->currentPublication : $submission->publications->find($version);
    }

    /**
     * All that the page of this version shows.
     *
     * @param  list<string>  $with  relations of the publication that this application shows, besides categories
     */
    public function page(Publication $publication, array $with): WorkPage
    {
        $publication->loadMissing(['categories', ...$with]);
        $submission = $publication->submission->loadMissing('funders', 'context')->loadVersions();
        $versions = $this->versionsOf($submission);
        // The addresses of the categories need it.
        $publication->categories->each->setRelation('context', $submission->context);

        return new WorkPage(
            publication: $publication,
            submission: $submission,
            doi: $publication->doi ?? $this->doiOfOtherVersion($submission, $publication, $versions),
            versions: $versions,
            firstPublished: $versions->min('date_published'),
        );
    }

    /** @return Collection<int, Publication> that are published, the latest first, with the number of approved comments */
    public function versionsOf(Submission $submission): Collection
    {
        return Publication::query()
            ->where('submission_id', $submission->id)
            ->where('status', PublicationStatus::Published)
            ->withCount(['userComments' => fn (Builder $comments) => $comments->where('is_approved', true)])
            ->with('doi')
            ->versionOrder()
            ->get()
            ->each->setRelation('submission', $submission)
            ->reverse()->values();
    }

    /** @param Collection<int, Publication> $versions */
    private function doiOfOtherVersion(Submission $submission, Publication $publication, Collection $versions): ?Doi
    {
        $settings = new DoiSettings($submission->context);

        return $versions->first(fn (Publication $version) => $version->doi !== null
            && $settings->family($version) === $settings->family($publication))?->doi;
    }
}

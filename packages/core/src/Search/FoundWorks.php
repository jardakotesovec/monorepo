<?php

namespace Pkp\Core\Search;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** The works to what a SearchEngine found. */
final class FoundWorks
{
    /**
     * An index of another program can be behind. What is not public is left out in any case.
     *
     * @param  LengthAwarePaginator<int, int>  $found
     * @param  list<string>  $with  relations of the publication, besides its submission and context
     * @return Collection<int, Publication> in the order of the search
     */
    public function load(LengthAwarePaginator $found, array $with): Collection
    {
        $order = array_flip($found->items());
        $works = Submission::query()->with(['context', 'currentPublication'])->findMany($found->items())
            ->filter(fn (Submission $submission) => $submission->currentPublication?->isPublished() ?? false)
            ->sortBy(fn (Submission $submission) => $order[$submission->id])
            ->map(fn (Submission $submission) => $submission->currentPublication->setRelation('submission', $submission));

        return new Collection($works->values()->all())->loadMissing($with);
    }

    /**
     * The same as a page of the API.
     *
     * @param  LengthAwarePaginator<int, int>  $found
     * @param  list<string>  $with
     * @return LengthAwarePaginator<int, Publication>
     */
    public function page(LengthAwarePaginator $found, array $with): LengthAwarePaginator
    {
        return new LengthAwarePaginator($this->load($found, $with), $found->total(), $found->perPage(), $found->currentPage(), [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ])->withQueryString();
    }
}

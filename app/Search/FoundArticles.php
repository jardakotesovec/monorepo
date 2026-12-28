<?php

namespace App\Search;

use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

/** The articles to what a SearchEngine found. */
final class FoundArticles
{
    /**
     * An index of another program can be behind. What is not public is left out in any case.
     *
     * @param  LengthAwarePaginator<int, int>  $found
     * @param  list<string>  $with  relations of the publication, besides its submission and journal
     * @return Collection<int, Publication> in the order of the search
     */
    public function load(LengthAwarePaginator $found, array $with): Collection
    {
        $order = array_flip($found->items());
        $articles = Submission::query()->with(['journal', 'currentPublication'])->findMany($found->items())
            ->filter(fn (Submission $submission) => $submission->currentPublication?->isPublished() ?? false)
            ->sortBy(fn (Submission $submission) => $order[$submission->id])
            ->map(fn (Submission $submission) => $submission->currentPublication->setRelation('submission', $submission));

        return new Collection($articles->values()->all())->loadMissing($with);
    }
}

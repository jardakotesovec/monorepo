<?php

namespace App\Queries;

use App\Localization\Languages;
use App\Models\Category;
use App\Models\Journal;
use Illuminate\Database\Eloquent\Collection;

/** The categories of a journal, by title in the language of the reader. */
final class CategoryList
{
    /** @return Collection<int, Category> with those below others, see parent_id */
    public function all(Journal $journal): Collection
    {
        $alphabet = Languages::alphabet();

        return $journal->categories()->get()
            ->each->setRelation('journal', $journal)
            ->sort(fn (Category $a, Category $b) => $alphabet->compare((string) $a->title, (string) $b->title))
            ->values();
    }

    /**
     * The way from the top to this category, without itself.
     *
     * @param  Collection<int, Category>  $all  of the journal
     * @return list<Category>
     */
    public function above(Category $category, Collection $all): array
    {
        $above = [];

        // One that was seen already ends it, should they go in a circle.
        while (($category = $all->find($category->parent_id)) !== null && ! in_array($category, $above, true)) {
            array_unshift($above, $category);
        }

        return $above;
    }

    /** @return Collection<int, Category> only those at the top */
    public function main(Journal $journal): Collection
    {
        return $this->all($journal)->whereNull('parent_id')->values();
    }
}

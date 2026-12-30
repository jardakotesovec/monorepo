<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;

/** The categories of a context, by title in the language of the reader. */
final class CategoryList
{
    /** @return Collection<int, Category> with those below others, see parent_id */
    public function all(Context $context): Collection
    {
        $alphabet = Languages::alphabet();

        return $context->categories()->get()
            ->each->setRelation('context', $context)
            ->sort(fn (Category $a, Category $b) => $alphabet->compare((string) $a->title, (string) $b->title))
            ->values();
    }

    /**
     * The way from the top to this category, without itself.
     *
     * @param  Collection<int, Category>  $all  of the context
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
    public function main(Context $context): Collection
    {
        return $this->all($context)->whereNull('parent_id')->values();
    }
}

<?php

namespace Pkp\Core\Actions\Categories;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Category;

/** Deletes a category with everything below it. The articles stay, they only are in one category less. */
final readonly class DeleteCategory
{
    public function __construct(private PublicFiles $files) {}

    public function handle(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $category->children()->get()->each(fn (Category $child) => $this->handle($child->setRelation('context', $category->context)));

            $this->files->delete($category->context, $category->image);
            $category->automaticAssignments()->delete();
            $category->delete();
        });
    }
}

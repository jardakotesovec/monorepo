<?php

namespace App\Actions\Categories;

use App\Files\PublicFiles;
use App\Models\Category;
use Illuminate\Support\Facades\DB;

/** Deletes a category with everything below it. The articles stay, they only are in one category less. */
final readonly class DeleteCategory
{
    public function __construct(private PublicFiles $files) {}

    public function handle(Category $category): void
    {
        DB::transaction(function () use ($category) {
            $category->children()->get()->each(fn (Category $child) => $this->handle($child->setRelation('journal', $category->journal)));

            $this->files->delete($category->journal, $category->image);
            // Images from earlier versions have a small copy.
            $this->files->delete($category->journal, isset($category->image['thumbnailName']) ? ['uploadName' => $category->image['thumbnailName']] : null);

            $category->automaticAssignments()->delete();
            $category->delete();
        });
    }
}

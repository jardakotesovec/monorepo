<?php

namespace App\Actions\Categories;

use App\Actions\Participants\SetAutomaticEditors;
use App\Files\PublicFiles;
use App\Models\Category;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final readonly class SaveCategory
{
    public function __construct(private PublicFiles $files, private SetAutomaticEditors $setEditors) {}

    /**
     * @param  array<string, mixed>  $changes  by attribute name, `image` as PublicFiles::replace() takes it
     * @param  list<array{userId: int, userGroupId: int}>|null  $editors  who gets the submissions; null to leave it
     */
    public function handle(Category $category, array $changes, ?array $editors, User $actor): Category
    {
        return DB::transaction(function () use ($category, $changes, $editors, $actor) {
            if (array_key_exists('image', $changes)) {
                $changes['image'] = $this->files->replace($category->journal, $category->image, $changes['image'], 'category', $actor);
            }

            $category->patch($changes)->save();

            if ($editors !== null) {
                $this->setEditors->handle($category, $editors);
            }

            return $category;
        });
    }
}

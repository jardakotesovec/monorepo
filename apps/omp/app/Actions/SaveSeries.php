<?php

namespace App\Actions;

use App\Catalog\Covers;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Sections\SaveSection;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\User;

/** What the core saves of a section, and the cover and the categories, which only a series has. */
final readonly class SaveSeries
{
    public function __construct(private SaveSection $save, private PublicFiles $files) {}

    /**
     * @param  array<string, mixed>  $changes  by attribute name, `image` as PublicFiles::replace() takes it, and category_ids: list<int>
     * @param  list<array{userId: int, userGroupId: int}>|null  $editors  who gets the submissions; null to leave it
     */
    public function handle(Series $series, array $changes, ?array $editors, User $actor): Series
    {
        return DB::transaction(function () use ($series, $changes, $editors, $actor) {
            if (array_key_exists('image', $changes)) {
                $changes['image'] = Covers::filesOfSeries($this->files)->replace($series->context, $series->image, $changes['image'], 'series', $actor);
            }

            $this->save->handle($series, Arr::except($changes, 'category_ids'), $editors);

            if (isset($changes['category_ids'])) {
                $series->categories()->sync($changes['category_ids']);
            }

            return $series;
        });
    }
}

<?php

namespace Pkp\Core\Actions\Website;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\User;

/** Saves something of the website that has one image. */
final readonly class SaveWithImage
{
    public function __construct(private PublicFiles $files) {}

    /** @param array<string, mixed> $changes by attribute name, `image` as PublicFiles::replace() takes it */
    public function handle(Announcement|Highlight $item, array $changes, User $actor): void
    {
        DB::transaction(function () use ($item, $changes, $actor) {
            if (array_key_exists('image', $changes)) {
                $changes['image'] = $this->files->in($item::IMAGE_FOLDER)
                    ->replace($item->owner(), $item->image, $changes['image'], 'image', $actor);
            }

            $item->patch($changes)->save();
        });
    }
}

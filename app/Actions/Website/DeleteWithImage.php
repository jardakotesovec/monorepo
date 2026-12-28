<?php

namespace App\Actions\Website;

use App\Files\PublicFiles;
use App\Models\Announcement;
use App\Models\Highlight;
use Illuminate\Support\Facades\DB;

final readonly class DeleteWithImage
{
    public function __construct(private PublicFiles $files) {}

    public function handle(Announcement|Highlight $item): void
    {
        DB::transaction(function () use ($item) {
            $this->files->in($item::IMAGE_FOLDER)->delete($item->owner(), $item->image);

            if ($item instanceof Announcement) {
                $item->notifications()->delete();
            }

            $item->delete();
        });
    }
}

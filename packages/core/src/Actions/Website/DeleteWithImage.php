<?php

namespace Pkp\Core\Actions\Website;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Highlight;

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

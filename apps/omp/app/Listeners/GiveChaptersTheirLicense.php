<?php

namespace App\Listeners;

use App\Enums\WorkType;
use App\Models\Chapter;
use Pkp\Core\Events\PublicationPublished;

/** In an edited volume each chapter has a licence of its own. Where nobody entered one, it gets that for all chapters. */
final class GiveChaptersTheirLicense
{
    public function handle(PublicationPublished $event): void
    {
        $publication = $event->publication;

        if ($publication->submission->getAttribute('work_type') !== WorkType::EditedVolume) {
            return;
        }

        if (blank($publication->chapter_license_url)) {
            $publication->update(['chapter_license_url' => $publication->license_url]);
        }

        $publication->chapters()->get()
            ->filter(fn (Chapter $chapter) => blank($chapter->license_url))
            ->each(fn (Chapter $chapter) => $chapter->update(['license_url' => $publication->chapter_license_url]));
    }
}

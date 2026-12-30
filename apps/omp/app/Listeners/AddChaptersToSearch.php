<?php

namespace App\Listeners;

use App\Models\Chapter;
use Pkp\Core\Events\SearchComposing;

/** A book is found by what its chapters are called and what they are about. */
final class AddChaptersToSearch
{
    public function handle(SearchComposing $event): void
    {
        foreach (Chapter::of($event->work)->get() as $chapter) {
            $event->add($chapter->title);
            $event->add($chapter->subtitle);
            $event->add($chapter->abstract);
        }
    }
}

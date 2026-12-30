<?php

namespace App\Listeners;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Submissions\EraseSubmissions;
use Pkp\Core\Events\ErasingSubmissions;

/** What belongs to the chapters and formats of books. They themselves go with their versions. */
final readonly class EraseChaptersAndFormats
{
    public function handle(ErasingSubmissions $event): void
    {
        $publications = EraseSubmissions::publications($event->submissions);

        EraseSubmissions::deleteOwned(Chapter::class, DB::table('submission_chapters')->whereIn('publication_id', $publications)->select('chapter_id'));
        EraseSubmissions::deleteOwned(
            PublicationFormat::class,
            DB::table('publication_formats')->whereIn('publication_id', $publications)->select('publication_format_id'),
        );
    }
}

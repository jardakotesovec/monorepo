<?php

namespace Pkp\Galleys;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Submissions\EraseSubmissions;
use Pkp\Core\Events\ErasingSubmissions;

final readonly class EraseGalleys
{
    public function handle(ErasingSubmissions $event): void
    {
        $galleys = DB::table('publication_galleys')->whereIn('publication_id', EraseSubmissions::publications($event->submissions));

        EraseSubmissions::deleteOwned(Galley::class, $galleys->clone()->select('galley_id'));
        $galleys->delete();
    }
}

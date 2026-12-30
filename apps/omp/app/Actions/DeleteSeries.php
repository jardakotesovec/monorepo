<?php

namespace App\Actions;

use App\Catalog\Covers;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Sections\DeleteSection;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Section as Series;

/** Only while there is no book in it. */
final readonly class DeleteSeries
{
    public function __construct(private DeleteSection $delete, private PublicFiles $files) {}

    public function handle(Series $series): void
    {
        DB::transaction(function () use ($series) {
            Covers::filesOfSeries($this->files)->delete($series->context, $series->image);
            $this->delete->handle($series);
        });
    }
}

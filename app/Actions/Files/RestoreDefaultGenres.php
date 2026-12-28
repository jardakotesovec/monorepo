<?php

namespace App\Actions\Files;

use App\Installation\DefaultText;
use App\Models\Genre;
use App\Models\Journal;
use Illuminate\Support\Facades\DB;

/** Sets the genres of the application back to what a new journal has. They keep their ids. */
final readonly class RestoreDefaultGenres
{
    private const array DEFAULTS = [
        'enabled' => true,
        'dependent' => false,
        'supplementary' => false,
        'required' => false,
        'supports_file_variants' => false,
    ];

    public function handle(Journal $journal): void
    {
        DB::transaction(function () use ($journal) {
            $genres = $journal->genres()->get()->toBase()->keyBy('entry_key');
            $defaults = DefaultText::data('genres');
            $position = 0;

            foreach ($defaults as $key => $attributes) {
                $genre = $genres->get($key) ?? $journal->genres()->make(['entry_key' => $key]);
                $genre->patch([
                    ...self::DEFAULTS,
                    ...$attributes,
                    'seq' => $position++,
                    'name' => DefaultText::in($journal->formLocales(), $attributes['name'])->all(),
                ])->save();
            }

            // The journal's own come after them.
            $genres->except(array_keys($defaults))->each(fn (Genre $genre) => $genre->update(['seq' => $position++]));
        });
    }
}

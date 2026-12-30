<?php

namespace Pkp\Core\Actions\Files;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Installation\DefaultText;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Genre;

/** Sets the genres of the application back to what a new context has. They keep their ids. */
final readonly class RestoreDefaultGenres
{
    private const array DEFAULTS = [
        'enabled' => true,
        'dependent' => false,
        'supplementary' => false,
        'required' => false,
        'supports_file_variants' => false,
    ];

    public function handle(Context $context): void
    {
        DB::transaction(function () use ($context) {
            $genres = $context->genres()->get()->toBase()->keyBy('entry_key');
            $defaults = DefaultText::data('genres');
            $position = 0;

            foreach ($defaults as $key => $attributes) {
                $genre = $genres->get($key) ?? $context->genres()->make(['entry_key' => $key]);
                $genre->patch([
                    ...self::DEFAULTS,
                    ...$attributes,
                    'seq' => $position++,
                    'name' => DefaultText::in($context->formLocales(), $attributes['name'])->all(),
                ])->save();
            }

            // The context's own come after them.
            $genres->except(array_keys($defaults))->each(fn (Genre $genre) => $genre->update(['seq' => $position++]));
        });
    }
}

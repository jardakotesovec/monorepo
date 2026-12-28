<?php

namespace App\Website\Blocks\Homepage;

use App\Extensions\Contracts\HomepageBlock;
use App\Files\PublicFiles;
use App\Models\Highlight;
use App\Models\Journal;
use App\Models\Site;

/** Teasers with a picture and a link. */
final readonly class HighlightsBlock implements HomepageBlock
{
    public function __construct(private PublicFiles $files) {}

    public function key(): string
    {
        return 'homepage-blocks.highlights';
    }

    public function title(): string
    {
        return __('common.highlights');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.highlights';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return true;
    }

    public function data(Journal|Site $owner): ?array
    {
        $highlights = Highlight::query()->ofOwner($owner)->orderBy('sequence')->orderBy('highlight_id')->get();
        $files = $this->files->in(Highlight::IMAGE_FOLDER);

        return $highlights->isEmpty() ? null : [
            'highlights' => $highlights,
            'images' => $highlights->mapWithKeys(fn (Highlight $highlight) => [$highlight->id => $files->describe($owner, $highlight->image)])->all(),
        ];
    }
}

<?php

namespace Pkp\Core\Website\Blocks\Homepage;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\Site;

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

    public function isFor(Context|Site $owner): bool
    {
        return true;
    }

    public function data(Context|Site $owner): ?array
    {
        $highlights = Highlight::query()->ofOwner($owner)->orderBy('sequence')->orderBy('highlight_id')->get();
        $files = $this->files->in(Highlight::IMAGE_FOLDER);

        return $highlights->isEmpty() ? null : [
            'highlights' => $highlights,
            'images' => $highlights->mapWithKeys(fn (Highlight $highlight) => [$highlight->id => $files->describe($owner, $highlight->image)])->all(),
        ];
    }
}

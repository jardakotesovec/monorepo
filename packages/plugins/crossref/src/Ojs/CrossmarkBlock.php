<?php

namespace Crossref\Ojs;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** The button that opens the Crossmark window with what has changed since the article was published. */
final readonly class CrossmarkBlock implements WorkBlock
{
    public function key(): string
    {
        return 'crossrefplugin::metadata-blocks.crossmark';
    }

    public function title(): string
    {
        return __('plugins.generic.crossref.settings.crossmark.label');
    }

    public function view(): string
    {
        return 'crossref::crossmark';
    }

    /** The window finds the article by the DOI in the head of the page. */
    public function data(WorkPage $article): ?array
    {
        return $article->doi !== null && ReaderServices::of($article->submission->context)->hasCrossmark ? [] : null;
    }
}

<?php

namespace Eidos\Blocks;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;

/** Asks authors for their work. The texts are options of the theme. */
final readonly class HowToSubmitBlock implements HomepageBlock
{
    public function key(): string
    {
        return 'homepage-blocks.how-to-submit';
    }

    public function title(): string
    {
        return __('plugins.themes.eidos.option.homepageBlocks.how-to-submit');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.how-to-submit';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return $owner instanceof Journal;
    }

    public function data(Journal|Site $owner): array
    {
        return ['journalName' => (string) $owner->name, 'url' => url("$owner->path/about/submissions")];
    }
}

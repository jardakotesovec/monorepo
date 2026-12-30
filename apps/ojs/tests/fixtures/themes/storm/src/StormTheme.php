<?php

namespace Storm;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Theme;

/** Made from a theme that is itself made from Eidos. It has a text in several languages and a block, and adds to a view of its parent. */
final class StormTheme extends Theme
{
    public function options(Journal|Site $owner): array
    {
        return [Field::string('warning')->localized()->default('plugins.themes.storm.warning')];
    }

    public function defaults(): array
    {
        return ['accent_color' => '#3F4A5A'];
    }

    public function boot(): void
    {
        $this->extend(HomepageBlock::class, ForecastBlock::class);
    }
}

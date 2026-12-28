<?php

namespace Storm;

use App\Extensions\Contracts\HomepageBlock;
use App\Fields\Field;
use App\Models\Journal;
use App\Models\Site;
use App\Website\Theme;

/** Made from a theme that is itself made from Eidos. It has a text in several languages and a block, and adds to a view of its parent. */
final class StormTheme extends Theme
{
    public static function options(Journal|Site $owner): array
    {
        return [Field::string('warning')->localized()->default('plugins.themes.storm.warning')];
    }

    public function boot(): void
    {
        $this->extend(HomepageBlock::class, ForecastBlock::class);
    }
}

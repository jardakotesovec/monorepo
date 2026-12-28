<?php

namespace Seaside;

use App\Events\HeadComposing;
use App\Fields\Field;
use App\Models\Journal;
use App\Models\Site;
use App\Website\ActiveTheme;
use App\Website\Theme;

/** A theme made from Eidos, with an option of its own and other defaults for those of Eidos. */
final class SeasideTheme extends Theme
{
    public static function options(Journal|Site $owner): array
    {
        return [
            Field::string('tide')->options(['low' => 'Low', 'high' => 'High'])->default('high'),
        ];
    }

    public static function defaults(): array
    {
        return ['site_width' => 'fixed', 'primary_color' => '#C7E3E8'];
    }

    public function menuAreas(): array
    {
        return ['harbour' => 'Harbour'];
    }

    public function cssVariables(ActiveTheme $theme): array
    {
        return ['--tide' => $theme->option('tide')];
    }

    public function boot(): void
    {
        $this->listen(HeadComposing::class, fn (HeadComposing $event) => $event->head->meta('weather', 'Fair & mild'));
        $this->fill('home.before', 'buoy::notice', fn () => ['text' => 'A warm <welcome>']);
    }
}

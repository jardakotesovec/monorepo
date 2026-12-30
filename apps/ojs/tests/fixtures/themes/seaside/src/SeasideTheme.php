<?php

namespace Seaside;

use Pkp\Core\Events\HeadComposing;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\ActiveTheme;
use Pkp\Core\Website\Theme;

/** A theme made from Eidos, with an option of its own and other defaults for those of Eidos. */
final class SeasideTheme extends Theme
{
    public function options(Journal|Site $owner): array
    {
        return [
            Field::string('tide')->options(['low' => 'Low', 'high' => 'High'])->default('high'),
        ];
    }

    public function defaults(): array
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

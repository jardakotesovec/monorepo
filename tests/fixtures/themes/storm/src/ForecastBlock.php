<?php

namespace Storm;

use App\Extensions\Contracts\HomepageBlock;
use App\Models\Journal;
use App\Models\Site;

final class ForecastBlock implements HomepageBlock
{
    public function key(): string
    {
        return 'homepage-blocks.forecast';
    }

    public function title(): string
    {
        return __('plugins.themes.storm.forecast');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.forecast';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return true;
    }

    public function data(Journal|Site $owner): array
    {
        return ['days' => ['Rain', 'Hail']];
    }
}

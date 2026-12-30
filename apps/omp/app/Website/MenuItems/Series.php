<?php

namespace App\Website\MenuItems;

use App\Website\SeriesLink;
use Pkp\Core\Extensions\Contracts\HasChoices;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** Leads to one series. The item has its id. */
final class Series implements HasChoices
{
    public function name(): string
    {
        return 'NMI_TYPE_SERIES';
    }

    public function title(): string
    {
        return __('navigation.navigationMenus.series.generic');
    }

    public function description(): string
    {
        return __('navigation.navigationMenus.series.description');
    }

    public function condition(): ?string
    {
        return null;
    }

    public function isForSite(): bool
    {
        return false;
    }

    public function choices(Press|Site $owner): array
    {
        return $owner instanceof Site ? [] : $owner->sections()->orderBy('seq')->orderBy('series_id')->get()
            ->mapWithKeys(fn (Section $series) => [$series->id => (string) $series->name()])->all();
    }

    /** None once the series was deleted. */
    public function url(NavigationMenuItem $item, Press|Site $owner, ?User $reader): ?string
    {
        $series = $owner instanceof Press ? $owner->sections()->find((int) $item->path) : null;

        return $series === null ? null : SeriesLink::to($owner, $series)->url;
    }
}

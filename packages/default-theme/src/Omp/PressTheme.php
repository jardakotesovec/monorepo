<?php

namespace DefaultTheme\Omp;

use DefaultTheme\DefaultTheme;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context as Press;

final class PressTheme extends DefaultTheme
{
    protected const bool SEARCH_LISTS_ALL = false;

    protected function ownViews(): string
    {
        return 'views-omp';
    }

    protected function descriptionOption(): Field
    {
        return Field::boolean('show_description_in_press_index')->label(self::LABEL.'showDescriptionInPressIndex.option');
    }

    protected function ownOptions(Press $press): array
    {
        return [
            Field::boolean('show_catalog_series_listing')->heading(self::LABEL.'showCatalogSeriesListing.label')
                ->label(self::LABEL.'showCatalogSeriesListing.option')->default(false),
        ];
    }
}

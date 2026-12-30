<?php

namespace Harbour;

use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Theme;

/** A theme made from the default one, for all three applications. */
final class HarbourTheme extends Theme
{
    /** Beside those of the default theme. One of the same name takes the place of that. */
    public function options(Context|Site $owner): array
    {
        return [
            Field::string('opening_hours')->localized()->label('Opening hours')->description('At the end of every page.'),
            // Not to be chosen: the header has no picture.
            Field::boolean('use_homepage_image_as_header')->hidden()->readOnly()->default(false),
        ];
    }

    /** Other values for options of the default theme. This one is the variable --base-colour of its styles. */
    public function defaults(): array
    {
        return ['base_colour' => '#0B3C49'];
    }

    /** Beside the two of the default theme, which are in the header. */
    public function menuAreas(): array
    {
        return ['footer' => 'Footer'];
    }
}

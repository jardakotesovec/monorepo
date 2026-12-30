<?php

namespace DefaultTheme\Ops;

use DefaultTheme\DefaultTheme;
use Pkp\Core\Fields\Field;

final class ServerTheme extends DefaultTheme
{
    protected function ownViews(): string
    {
        return 'views-ops';
    }

    protected function descriptionOption(): Field
    {
        return Field::boolean('show_description_in_server_index')->label(self::LABEL.'showDescriptionInServerIndex.option');
    }
}

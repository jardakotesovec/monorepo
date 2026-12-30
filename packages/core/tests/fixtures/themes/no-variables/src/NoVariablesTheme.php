<?php

namespace NoVariables;

use Pkp\Core\Website\ActiveTheme;
use Pkp\Core\Website\Theme;
use RuntimeException;

final class NoVariablesTheme extends Theme
{
    public function cssVariables(ActiveTheme $theme): array
    {
        throw new RuntimeException('The variables are broken.');
    }
}

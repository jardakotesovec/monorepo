<?php

namespace NoOptions;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Theme;
use RuntimeException;

final class NoOptionsTheme extends Theme
{
    public function options(Context|Site $owner): array
    {
        throw new RuntimeException('The options are broken.');
    }
}

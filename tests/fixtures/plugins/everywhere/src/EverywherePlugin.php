<?php

namespace Everywhere;

use App\Fields\Field;
use App\Plugins\Plugin;

final class EverywherePlugin extends Plugin
{
    public static function settings(): array
    {
        return [Field::string('account')];
    }
}

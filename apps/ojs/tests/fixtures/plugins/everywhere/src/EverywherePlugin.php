<?php

namespace Everywhere;

use Pkp\Core\Fields\Field;
use Pkp\Core\Plugins\Plugin;

final class EverywherePlugin extends Plugin
{
    public static function settings(): array
    {
        return [Field::string('account')];
    }

    /** Which one it works with, wherever the reader is. */
    public function account(): ?string
    {
        return $this->setting('account');
    }
}

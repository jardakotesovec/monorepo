<?php

namespace Buoy;

use Pkp\Core\Plugins\Plugin;

/** Has a view that a theme can replace. */
final class BuoyPlugin extends Plugin
{
    public function boot(): void
    {
        $this->fill('home.before', 'buoy::notice', fn () => ['text' => 'swims']);
        $this->fill('site.footer', 'buoy::notice', fn () => null);
    }
}

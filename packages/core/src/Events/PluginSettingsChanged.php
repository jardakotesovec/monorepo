<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Context;
use Pkp\Core\Plugins\Manifest;

/**
 * A manager has switched a plugin on or off, or saved its settings. What the
 * plugin itself writes to its settings does not count.
 */
final readonly class PluginSettingsChanged
{
    use Dispatchable;

    /** @param Context|null $context null for the whole site */
    public function __construct(public Manifest $plugin, public ?Context $context) {}
}

<?php

namespace App\Events;

use App\Models\Journal;
use App\Plugins\Manifest;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * A manager has switched a plugin on or off, or saved its settings. What the
 * plugin itself writes to its settings does not count.
 */
final readonly class PluginSettingsChanged
{
    use Dispatchable;

    /** @param Journal|null $journal null for the whole site */
    public function __construct(public Manifest $plugin, public ?Journal $journal) {}
}

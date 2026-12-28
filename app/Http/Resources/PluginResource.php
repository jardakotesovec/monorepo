<?php

namespace App\Http\Resources;

use App\Models\Journal;
use App\Models\Site;
use App\Plugins\Manifest;
use App\Plugins\PluginManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * A plugin, as the journal or the site uses it.
 *
 * @mixin Manifest
 */
final class PluginResource extends Resource
{
    public function __construct(Manifest $plugin, private readonly Journal|Site $owner)
    {
        parent::__construct($plugin);
    }

    public function toArray(Request $request): array
    {
        $plugins = app(PluginManager::class);

        return [
            'name' => $this->name,
            'title' => __($this->title),
            'description' => __($this->description),
            'version' => $this->version,
            /** @var bool */
            'isEnabled' => $plugins->settings($this->name, $this->siteWide || $this->owner instanceof Site ? null : $this->owner)->isEnabled(),
            'isSiteWide' => $this->siteWide,
            /** @var bool It could not be started. The reason is in the log. */
            'isBroken' => isset($plugins->failures()[$this->name]),
            'can' => [
                'update' => Gate::allows('update', [$this->resource, $this->owner]),
                'manageSettings' => Gate::allows('manageSettings', [$this->resource, $this->owner]),
            ],
        ];
    }
}

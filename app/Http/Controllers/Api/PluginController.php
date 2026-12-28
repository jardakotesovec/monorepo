<?php

namespace App\Http\Controllers\Api;

use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Events\PluginSettingsChanged;
use App\Http\Requests\UpdatePluginRequest;
use App\Http\Requests\UpdatePluginSettingsRequest;
use App\Http\Resources\PluginResource;
use App\Http\Resources\PluginSettingsResource;
use App\Models\Journal;
use App\Models\Site;
use App\Plugins\Manifest;
use App\Plugins\PluginManager;
use App\Plugins\PluginSettings;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * The installed plugins: which of them the journal, or the site, uses and how they are set up.
 * The options of the theme in use are set up here too. For the list of themes see ThemeController.
 */
final readonly class PluginController
{
    public function __construct(private PluginManager $plugins) {}

    /** Those for the whole site are only in the list for its administrators. */
    public function index(Journal|Site $owner): AnonymousResourceCollection
    {
        $plugins = collect($this->plugins->all())
            ->reject(fn (Manifest $plugin) => $plugin->isTheme())
            ->filter(fn (Manifest $plugin) => $owner instanceof Site
                ? $plugin->siteWide
                : ! $plugin->siteWide || request()->user()->isSiteAdmin())
            ->sortBy(fn (Manifest $plugin) => mb_strtolower(__($plugin->title)))
            ->values();

        return PluginResource::collection($plugins->map(fn (Manifest $plugin) => new PluginResource($plugin, $owner)));
    }

    public function update(UpdatePluginRequest $request, Journal|Site $owner, Manifest $plugin, Audit $audit): PluginResource
    {
        $enabled = $request->boolean('isEnabled');
        $settings = $this->settingsOf($plugin, $owner);

        if ($settings->isEnabled() !== $enabled) {
            $settings->setEnabled($enabled);
            PluginSettingsChanged::dispatch($plugin, $owner instanceof Journal ? $owner : null);
            $audit->record($enabled ? AuditEvent::PluginEnabled : AuditEvent::PluginDisabled, ['plugin' => $plugin->name]);
        }

        return new PluginResource($plugin, $owner);
    }

    public function settings(Journal|Site $owner, Manifest $plugin): PluginSettingsResource
    {
        return new PluginSettingsResource($this->settingsOf($plugin, $owner));
    }

    public function updateSettings(UpdatePluginSettingsRequest $request, Journal|Site $owner, Manifest $plugin): PluginSettingsResource
    {
        $settings = $this->settingsOf($plugin, $owner);
        $settings->update($request->settings());
        PluginSettingsChanged::dispatch($plugin, $owner instanceof Journal ? $owner : null);

        return new PluginSettingsResource($settings);
    }

    private function settingsOf(Manifest $plugin, Journal|Site $owner): PluginSettings
    {
        return $this->plugins->settings($plugin->name, $owner instanceof Journal ? $owner : null);
    }
}

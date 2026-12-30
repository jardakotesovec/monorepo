<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Events\PluginSettingsChanged;
use Pkp\Core\Http\Requests\UpdatePluginRequest;
use Pkp\Core\Http\Requests\UpdatePluginSettingsRequest;
use Pkp\Core\Http\Resources\PluginResource;
use Pkp\Core\Http\Resources\PluginSettingsResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;

/**
 * The installed plugins: which of them the context, or the site, uses and how they are set up.
 * The options of the theme in use are set up here too. The list of themes has an address of its own.
 */
final readonly class PluginController
{
    public function __construct(private PluginManager $plugins) {}

    /** Those for the whole site are only in the list for its administrators. Of those that nobody can read there is only the name. */
    public function index(Context|Site $owner): AnonymousResourceCollection
    {
        $plugins = collect($this->plugins->all())
            ->reject(fn (Manifest $plugin) => $plugin->isTheme())
            ->filter(fn (Manifest $plugin) => $owner instanceof Site
                ? $plugin->siteWide
                : ! $plugin->siteWide || request()->user()->isSiteAdmin())
            ->sortBy(fn (Manifest $plugin) => mb_strtolower(__($plugin->title)))
            ->values();

        return PluginResource::collection($plugins->map(fn (Manifest $plugin) => new PluginResource($plugin, $owner)))
            ->additional(['meta' => [/** @var list<string> */ 'unreadable' => $this->plugins->unreadable()]]);
    }

    public function update(UpdatePluginRequest $request, Context|Site $owner, Manifest $plugin, Audit $audit): PluginResource
    {
        $enabled = $request->boolean('isEnabled');
        $settings = $this->settingsOf($plugin, $owner);

        if ($settings->isEnabled() !== $enabled) {
            $settings->setEnabled($enabled);
            PluginSettingsChanged::dispatch($plugin, $owner instanceof Context ? $owner : null);
            $audit->record($enabled ? AuditEvent::PluginEnabled : AuditEvent::PluginDisabled, ['plugin' => $plugin->name]);
        }

        return new PluginResource($plugin, $owner);
    }

    public function settings(Context|Site $owner, Manifest $plugin): PluginSettingsResource
    {
        return new PluginSettingsResource($this->settingsOf($plugin, $owner));
    }

    public function updateSettings(UpdatePluginSettingsRequest $request, Context|Site $owner, Manifest $plugin): PluginSettingsResource
    {
        $settings = $this->settingsOf($plugin, $owner);
        $settings->update($request->settings());
        PluginSettingsChanged::dispatch($plugin, $owner instanceof Context ? $owner : null);

        return new PluginSettingsResource($settings);
    }

    private function settingsOf(Manifest $plugin, Context|Site $owner): PluginSettings
    {
        return $this->plugins->settings($plugin->name, $owner instanceof Context ? $owner : null);
    }
}

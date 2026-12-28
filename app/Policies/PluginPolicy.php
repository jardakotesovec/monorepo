<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Plugins\Manifest;
use App\Plugins\PluginManager;
use App\Website\Themes;

/**
 * A plugin belongs to those who configure the journal, one for the whole site
 * to its administrators. Themes are for journals and for the site; which one is
 * used is a setting of the website.
 */
final readonly class PluginPolicy
{
    public function __construct(private PluginManager $plugins, private Themes $themes) {}

    public function viewAny(User $user, Journal|Site $owner): bool
    {
        return $owner instanceof Journal ? $user->can('manageSettings', $owner) : $user->isSiteAdmin();
    }

    public function chooseTheme(User $user, Journal|Site $owner): bool
    {
        return $this->viewAny($user, $owner);
    }

    /** Whether it is used. */
    public function update(User $user, Manifest $plugin, Journal|Site $owner): bool
    {
        return ! $plugin->isTheme() && $plugin->siteWide === ($owner instanceof Site) && $this->viewAny($user, $owner);
    }

    public function manageSettings(User $user, Manifest $plugin, Journal|Site $owner): bool
    {
        $isActive = $plugin->isTheme()
            ? $this->viewAny($user, $owner) && $this->themes->of($owner)->manifest === $plugin
            : $this->update($user, $plugin, $owner) && $this->plugins->isActive($plugin->name, $owner instanceof Journal ? $owner : null);

        return $isActive && $this->plugins->fieldsOf($plugin, $owner instanceof Journal ? $owner : null) !== [];
    }
}

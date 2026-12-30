<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Website\Themes;

/**
 * A plugin belongs to those who configure the context, one for the whole site
 * to its administrators. Themes are for contexts and for the site; which one is
 * used is a setting of the website.
 */
final readonly class PluginPolicy
{
    public function __construct(private PluginManager $plugins, private Themes $themes) {}

    public function viewAny(User $user, Context|Site $owner): bool
    {
        return $owner instanceof Context ? $user->can('manageSettings', $owner) : $user->isSiteAdmin();
    }

    public function chooseTheme(User $user, Context|Site $owner): bool
    {
        return $this->viewAny($user, $owner);
    }

    /** Whether it is used. */
    public function update(User $user, Manifest $plugin, Context|Site $owner): bool
    {
        return ! $plugin->isTheme() && $plugin->siteWide === ($owner instanceof Site) && $this->viewAny($user, $owner);
    }

    public function manageSettings(User $user, Manifest $plugin, Context|Site $owner): bool
    {
        $isActive = $plugin->isTheme()
            ? $this->viewAny($user, $owner) && $this->themes->of($owner)->manifest === $plugin
            : $this->update($user, $plugin, $owner) && $this->plugins->isActive($plugin->name, $owner instanceof Context ? $owner : null);

        return $isActive && $this->plugins->fieldsOf($plugin, $owner instanceof Context ? $owner : null) !== [];
    }
}

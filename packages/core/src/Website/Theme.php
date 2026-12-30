<?php

namespace Pkp\Core\Website;

use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\Plugin;

/**
 * Base of every theme: a plugin that says how the public pages look.
 *
 * Its views, in resources/views, take the place of views of the same name of
 * its parent, which it names in plugin.json. A theme without a parent has all
 * the views that a website needs, see ThemeContractTest. In
 * resources/views/vendor/{plugin} a theme can replace the views of plugins.
 *
 * A theme is active where the website uses it or a theme that is made from
 * it. What it does in boot() with listen(), extend() and fill() goes for these
 * contexts only.
 */
abstract class Theme extends Plugin
{
    /**
     * Where its views are. The first directory that has a view is used.
     *
     * @return list<string>
     */
    public function views(): array
    {
        return [$this->manifest->path('resources/views')];
    }

    /**
     * What can be chosen for the look of the website. A theme has the options
     * of its parent too. One of the same name takes the place of that.
     *
     * @return list<Field>
     */
    public function options(Context|Site $owner): array
    {
        return [];
    }

    /**
     * What is chosen in the options of its parents until the context chooses something else.
     *
     * @return array<string, mixed> e.g. ['primary_color' => '#1F4D2B']
     */
    public function defaults(): array
    {
        return [];
    }

    /** They are options, because they can be others for the site than for contexts. */
    final public static function settings(): array
    {
        return [];
    }

    /**
     * Places for menus, in addition to those of the parent. A view shows one
     * with `$frame->menu('primary')`.
     *
     * @return array<string, string> keys of messages by the name of the area
     */
    public function menuAreas(): array
    {
        return [];
    }

    /**
     * Colours, fonts and the like that follow from the options, as variables
     * for the style sheet. They are added to those of the parent.
     *
     * @return array<string, string> e.g. ['--color-primary' => '#F4F1EA']
     */
    public function cssVariables(ActiveTheme $theme): array
    {
        return [];
    }

    /** What the pages show with the chosen options. A theme that says nothing has that of its parent. */
    public function contents(ActiveTheme $theme): ?PageContents
    {
        return null;
    }
}

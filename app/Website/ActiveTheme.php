<?php

namespace App\Website;

use App\Plugins\Manifest;
use App\Plugins\PluginSettings;
use Illuminate\Support\HtmlString;

/** The theme of a journal or of the site with the options chosen there. Views get it as `$theme`. */
final readonly class ActiveTheme
{
    /**
     * @param  list<Manifest>  $chain  the theme, its parent, and so on until Eidos
     * @param  list<Theme>  $providers  in the same order
     */
    public function __construct(
        public Manifest $manifest,
        public array $chain,
        private array $providers,
        private PluginSettings $settings,
    ) {}

    public function option(string $name): mixed
    {
        return $this->settings->get($name);
    }

    /**
     * A localized option for the present reader. Managers can write {$name} for a value.
     *
     * @param  array<string, string>  $values  by name. They are put in as they are
     */
    public function text(string $option, array $values = []): string
    {
        return strtr($this->settings->text($option), array_combine(
            array_map(fn (string $name) => '{$'.$name.'}', array_keys($values)),
            $values,
        ));
    }

    /** @return array<string, string> keys of messages by the name of the area */
    public function menuAreas(): array
    {
        return array_merge(...array_map(fn (Theme $theme) => $theme->menuAreas(), array_reverse($this->providers)));
    }

    /**
     * What the theme and its parents choose, as the inside of a rule.
     *
     * @param  array<string, string>  $more  of the page, by name
     */
    public function cssVariables(array $more = []): HtmlString
    {
        $variables = array_merge(...array_map(fn (Theme $theme) => $theme->cssVariables($this), array_reverse($this->providers)), ...[$more]);

        // Some come from settings, so nothing may end the rule or the element.
        $variables = array_filter($variables, fn (string $value) => preg_match('/[<>{};]/', $value) === 0);

        return new HtmlString(implode('', array_map(
            fn (string $name, string $value) => "$name:$value;",
            array_keys($variables),
            $variables,
        )));
    }
}

<?php

namespace Pkp\Core\Website;

use Illuminate\Support\HtmlString;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginSettings;
use Throwable;

/** The theme of a context or of the site with the options chosen there. Views get it as `$theme`. */
final readonly class ActiveTheme
{
    /**
     * @param  list<Manifest>  $chain  the theme, its parent, and so on
     * @param  list<Theme>  $providers  in the same order
     */
    public function __construct(
        public Manifest $manifest,
        public array $chain,
        private array $providers,
        private PluginSettings $settings,
    ) {}

    /** @return list<string> directories, that of the theme first */
    public function views(): array
    {
        return array_merge(...array_map(fn (Theme $theme) => $theme->views(), $this->providers));
    }

    /** What the pages show. Without the answer of a theme that fails, it is that of its parent. */
    public function contents(): PageContents
    {
        foreach ($this->providers as $provider) {
            try {
                $contents = $provider->contents($this);
            } catch (Throwable $exception) {
                report($exception);

                continue;
            }

            if ($contents !== null) {
                return $contents;
            }
        }

        return new PageContents;
    }

    public function option(string $name): mixed
    {
        return $this->settings->get($name);
    }

    /** @return array<string, mixed> all by name. A context can have others than the site */
    public function options(): array
    {
        return $this->settings->all();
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
        $variables = array_merge(...array_map($this->variablesOf(...), array_reverse($this->providers)), ...[$more]);

        // Some come from settings, so nothing may end the rule or the element.
        $variables = array_filter($variables, fn (string $value) => preg_match('/[<>{};]/', $value) === 0);

        return new HtmlString(implode('', array_map(
            fn (string $name, string $value) => "$name:$value;",
            array_keys($variables),
            $variables,
        )));
    }

    /**
     * Without those of a theme that fails, the page has the colours of its parents.
     *
     * @return array<string, string>
     */
    private function variablesOf(Theme $theme): array
    {
        try {
            return $theme->cssVariables($this);
        } catch (Throwable $exception) {
            report($exception);

            return [];
        }
    }
}

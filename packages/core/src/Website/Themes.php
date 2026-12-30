<?php

namespace Pkp\Core\Website;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\FileViewFinder;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\Manifest;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;
use Pkp\Core\Plugins\PluginSettingsStore;
use Pkp\Core\Support\CurrentContext;
use RuntimeException;
use Throwable;

/** The installed themes, and which of them a website uses. */
final class Themes
{
    /** @var array<string, ActiveTheme> by owner and name of the theme */
    private array $active = [];

    public function __construct(
        private readonly Application $app,
        private readonly PluginManager $plugins,
        private readonly PluginSettingsStore $settings,
        private readonly CurrentContext $context,
    ) {}

    /** @return list<Manifest> what can be chosen, by title */
    public function all(): array
    {
        return collect($this->plugins->all())
            ->filter(fn (Manifest $plugin) => $this->chainOf($plugin->name) !== null)
            ->sortBy(fn (Manifest $plugin) => mb_strtolower(__($plugin->title)))
            ->values()
            ->all();
    }

    /**
     * The chosen theme, or the usual one if it is not installed. The choice stays
     * as it is, so the theme is back as soon as it is installed again.
     *
     * @return non-empty-list<Manifest> with those that it is made from
     */
    public function chosen(Context|Site $owner): array
    {
        return $this->chainOf($owner->theme_plugin_path) ?? $this->usual();
    }

    /** The chosen theme with its options. */
    public function of(Context|Site $owner): ActiveTheme
    {
        return $this->active[($owner instanceof Context ? $owner->id : 'site').":$owner->theme_plugin_path"] ??= $this->make($owner);
    }

    public function current(): ActiveTheme
    {
        return $this->of($this->context->get() ?? Site::current());
    }

    /**
     * Those of its parents too. One of the same name takes the place of that. What the owner has chosen for a parent goes
     * for the theme as well until something else is chosen there, as in version 3.
     *
     * @return list<Field>
     */
    public function optionsOf(Manifest $theme, Context|Site $owner): array
    {
        $options = [];
        $chosen = [];

        foreach (array_reverse($this->chainOf($theme->name) ?? []) as $manifest) {
            $provider = $this->provider($manifest);
            $own = array_column($provider->options($owner), null, 'name');
            $options = [...$options, ...$own];
            $chosen = array_diff_key($chosen, $own);

            foreach (array_intersect_key([...$provider->defaults(), ...$chosen], $options) as $name => $default) {
                $options[$name]->default($default);
            }

            if ($manifest !== $theme) {
                $chosen = [...$chosen, ...$this->chosenFor($manifest, $options, $owner)];
            }
        }

        return array_values($options);
    }

    /**
     * Without texts in several languages, whose default is the key of a message.
     *
     * @param  array<string, Field>  $options  by name
     * @return array<string, mixed> values by name, where they are not the usual ones
     */
    private function chosenFor(Manifest $theme, array $options, Context|Site $owner): array
    {
        $settings = new PluginSettings($this->settings, $theme, $options, $owner instanceof Context ? $owner->id : null);
        $options = array_filter($options, fn (Field $option) => ! $option->localized);

        return array_filter(
            array_map(fn (Field $option) => $settings->get($option->name), $options),
            fn (mixed $value, string $name) => $value !== $options[$name]->default,
            ARRAY_FILTER_USE_BOTH,
        );
    }

    /** Take the views from this theme until apply() is called for another one. */
    public function apply(?ActiveTheme $theme = null): void
    {
        $theme ??= $this->current();
        $directories = $theme->views();

        $views = $this->app->make(Factory::class);
        $finder = $views->getFinder();
        assert($finder instanceof FileViewFinder);

        $this->takeViewsFrom($directories);

        foreach ($finder->getHints() as $namespace => $paths) {
            $finder->replaceNamespace($namespace, [
                ...array_filter(array_map(fn (string $directory) => "$directory/vendor/$namespace", $directories), is_dir(...)),
                ...array_filter($paths, fn (string $path) => ! $this->isReplacement($path)),
            ]);
        }

        $views->share('theme', $theme);
    }

    /** For pages that must work when nothing else does: no database, no settings, only the theme that has no parent. */
    public function applyRootViews(): void
    {
        $this->takeViewsFrom($this->provider(array_last($this->usual()))->views());
    }

    /** For the command that compiles them. A view asks only for names, so it does not matter which theme has the one that is found. */
    public function applyAllViews(): void
    {
        $this->takeViewsFrom(array_merge(...array_map(fn (Manifest $theme) => $this->provider($theme)->views(), $this->all())));
    }

    /** @param list<string> $directories */
    private function takeViewsFrom(array $directories): void
    {
        $finder = $this->app->make(Factory::class)->getFinder();
        assert($finder instanceof FileViewFinder);

        $finder->setPaths([...array_filter($directories, is_dir(...)), ...config('view.paths')]);
        $finder->flush();
    }

    /** A theme whose options cannot be read is broken: the website takes the usual one. */
    private function make(Context|Site $owner): ActiveTheme
    {
        $chain = $this->chosen($owner);

        try {
            return new ActiveTheme(
                $chain[0],
                $chain,
                array_map($this->provider(...), $chain),
                $this->plugins->settings($chain[0]->name, $owner instanceof Context ? $owner : null),
            );
        } catch (Throwable $exception) {
            if ($chain[0] === $this->usual()[0]) {
                throw $exception;
            }

            $this->plugins->fail($chain[0]->name, $exception);

            return $this->make($owner);
        }
    }

    private function provider(Manifest $theme): Theme
    {
        $provider = $this->plugins->provider($theme->name);

        return $provider instanceof Theme ? $provider : throw new RuntimeException("The provider of $theme->name does not extend ".Theme::class.'.');
    }

    /** @return non-empty-list<Manifest> of new contexts, see the configuration */
    public function usual(): array
    {
        $name = config('pkp.theme');

        return $this->chainOf($name) ?? throw new RuntimeException("The theme $name, which the configuration names, is missing or broken.");
    }

    /** @return ?non-empty-list<Manifest> the theme, its parent, and so on, or null if one of them is missing, is broken, or names one before it */
    private function chainOf(?string $name): ?array
    {
        $chain = [];

        do {
            $theme = $name === null ? null : $this->plugins->find($name);

            if (! $theme?->isTheme() || ! $this->plugins->works($name) || in_array($theme, $chain, true)) {
                return null;
            }

            $chain[] = $theme;
            $name = $theme->parent;
        } while ($name !== null);

        return $chain;
    }

    /** Views of a plugin that some theme has in its place. The finder follows links in the paths it gets. */
    private function isReplacement(string $path): bool
    {
        return array_any($this->all(), fn (Manifest $theme) => fnmatch(realpath($theme->path()).'/resources/views*/vendor/*', $path));
    }
}

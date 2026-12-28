<?php

namespace App\Website;

use App\Fields\Field;
use App\Models\Journal;
use App\Models\Site;
use App\Plugins\Manifest;
use App\Plugins\PluginManager;
use App\Support\CurrentJournal;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\FileViewFinder;
use RuntimeException;

/** The installed themes, and which of them a website uses. */
final class Themes
{
    /** What another theme does not have comes from here. */
    public const string ROOT = 'eidos';

    /** @var array<string, ActiveTheme> by owner and name of the theme */
    private array $active = [];

    public function __construct(
        private readonly Application $app,
        private readonly PluginManager $plugins,
        private readonly CurrentJournal $journal,
    ) {}

    /** @return list<Manifest> by title */
    public function all(): array
    {
        return collect($this->plugins->all())
            ->filter(fn (Manifest $plugin) => $plugin->isTheme() && $this->plugins->works($plugin->name))
            ->sortBy(fn (Manifest $plugin) => mb_strtolower(__($plugin->title)))
            ->values()
            ->all();
    }

    /**
     * The chosen theme, or Eidos if it is not installed. The choice stays as it
     * is, so the theme is back as soon as it is installed again.
     *
     * @return non-empty-list<Manifest> with those that it is made from
     */
    public function chosen(Journal|Site $owner): array
    {
        return $this->chainOf($this->find($owner->theme_plugin_path) ?? $this->root());
    }

    /** The chosen theme with its options. */
    public function of(Journal|Site $owner): ActiveTheme
    {
        return $this->active[($owner instanceof Journal ? $owner->id : 'site').":$owner->theme_plugin_path"] ??= $this->make($owner);
    }

    public function current(): ActiveTheme
    {
        return $this->of($this->journal->get() ?? Site::current());
    }

    /** @return non-empty-list<Manifest> the theme, its parent, and so on until Eidos */
    public function chainOf(Manifest $theme): array
    {
        $chain = [$theme];

        while ($theme->name !== self::ROOT) {
            $parent = $this->find($theme->parent) ?? $this->root();
            // Two themes that name each other end at the root.
            $theme = in_array($parent, $chain, true) ? $this->root() : $parent;
            $chain[] = $theme;
        }

        return $chain;
    }

    /**
     * Those of its parents too. One of the same name takes the place of that.
     *
     * @return list<Field>
     */
    public function optionsOf(Manifest $theme, Journal|Site $owner): array
    {
        $options = [];

        foreach (array_reverse($this->chainOf($theme)) as $manifest) {
            $provider = $this->provider($manifest);
            $options = [...$options, ...array_column($provider::options($owner), null, 'name')];

            foreach (array_intersect_key($provider::defaults(), $options) as $name => $default) {
                $options[$name]->default($default);
            }
        }

        return array_values($options);
    }

    /** Take the views from this theme until apply() is called for another one. */
    public function apply(?ActiveTheme $theme = null): void
    {
        $theme ??= $this->current();
        $directories = array_map(
            fn (Manifest $manifest) => $manifest->path('resources/views'),
            array_filter($theme->chain, fn (Manifest $manifest) => $manifest->name !== self::ROOT),
        );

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

    /** For pages that must work when nothing else does: no database, no settings, no other themes. */
    public function applyRootViews(): void
    {
        $this->takeViewsFrom([]);
    }

    /** @param list<string> $directories */
    private function takeViewsFrom(array $directories): void
    {
        $finder = $this->app->make(Factory::class)->getFinder();
        assert($finder instanceof FileViewFinder);

        $finder->setPaths([...array_filter($directories, is_dir(...)), ...config('view.paths')]);
        $finder->flush();
    }

    private function make(Journal|Site $owner): ActiveTheme
    {
        $chain = $this->chosen($owner);

        return new ActiveTheme(
            $chain[0],
            $chain,
            array_map($this->provider(...), $chain),
            $this->plugins->settings($chain[0]->name, $owner instanceof Journal ? $owner : null),
        );
    }

    private function provider(Manifest $theme): Theme
    {
        $provider = $this->plugins->provider($theme->name);

        return $provider instanceof Theme ? $provider : throw new RuntimeException("The provider of $theme->name does not extend ".Theme::class.'.');
    }

    private function find(?string $name): ?Manifest
    {
        $theme = $name === null ? null : $this->plugins->find($name);

        return $theme?->isTheme() && $this->plugins->works($name) ? $theme : null;
    }

    private function root(): Manifest
    {
        return $this->find(self::ROOT) ?? throw new RuntimeException('The theme Eidos in plugins/eidos is missing or broken.');
    }

    /** Views of a plugin that some theme has in its place. The finder follows links in the paths it gets. */
    private function isReplacement(string $path): bool
    {
        return array_any($this->all(), fn (Manifest $theme) => str_starts_with($path, realpath($theme->path()).'/resources/views/vendor/'));
    }
}

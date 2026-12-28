<?php

namespace App\Plugins;

use App\Fields\Field;
use App\Models\Journal;
use App\Models\Site;
use App\Support\CurrentJournal;
use App\Website\Themes;
use Closure;
use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Foundation\Application;
use InvalidArgumentException;
use Throwable;

/**
 * Knows the installed plugins and which of them are active.
 *
 * Every installed plugin is booted once and registers all it has to offer.
 * Whether it takes effect is asked when it matters, for the journal at hand.
 * So one queue worker can serve many journals with different plugins, and
 * routes and events can be cached.
 */
final class PluginManager
{
    /** @var array<string, Manifest>|null */
    private ?array $manifests = null;

    /** @var array<string, Plugin> */
    private array $providers = [];

    /** @var array<string, string> why a plugin could not be loaded */
    private array $failures = [];

    /** @var list<string> */
    private readonly array $directories;

    private bool $allActive = false;

    /** @param string ...$directories that have the plugins, each in a directory of its own */
    public function __construct(private readonly Application $app, string ...$directories)
    {
        $this->directories = array_values($directories);
    }

    /** @return array<string, Manifest> by plugin name */
    public function all(): array
    {
        if ($this->manifests !== null) {
            return $this->manifests;
        }

        $this->manifests = [];

        foreach (array_merge(...array_map(fn (string $directory) => glob("$directory/*/plugin.json") ?: [], $this->directories)) as $file) {
            try {
                $manifest = Manifest::fromFile($file);
                $this->manifests[$manifest->name] = $manifest;
            } catch (Throwable $exception) {
                $this->fail(basename(dirname($file)), $exception);
            }
        }

        return $this->manifests;
    }

    public function find(string $name): ?Manifest
    {
        return $this->all()[$name] ?? null;
    }

    /**
     * Called once by the PluginServiceProvider, as bootProviders() is. Laravel would do both itself, but then an
     * error in one plugin would take the whole site down.
     */
    public function registerProviders(): void
    {
        $loader = new ClassLoader;

        foreach ($this->all() as $manifest) {
            $loader->addPsr4($manifest->namespace, $manifest->path('src'));

            if (is_file($autoload = $manifest->path('vendor/autoload.php'))) {
                require_once $autoload;
            }
        }

        $loader->register();

        foreach ($this->all() as $name => $manifest) {
            try {
                $provider = new $manifest->provider($this->app, $manifest);
                $provider->register();
                $this->providers[$name] = $provider;
            } catch (Throwable $exception) {
                $this->fail($name, $exception);
            }
        }

        if ($this->app->isBooted()) {
            $this->bootProviders();
        }
    }

    public function bootProviders(): void
    {
        foreach ($this->providers as $name => $provider) {
            try {
                $provider->callBootingCallbacks();

                if (method_exists($provider, 'boot')) {
                    $this->app->call([$provider, 'boot']);
                }

                $provider->callBootedCallbacks();
            } catch (Throwable $exception) {
                $this->fail($name, $exception);
            }
        }
    }

    /**
     * Is the plugin switched on for this journal, by default the current one?
     * A theme is while the website uses it, or a theme that is made from it.
     */
    public function isActive(string $name, Journal|int|null $journal = null): bool
    {
        $manifest = $this->find($name);

        if (! $manifest || isset($this->failures[$name])) {
            return false;
        }

        if ($this->allActive) {
            return true;
        }

        if ($manifest->isTheme()) {
            $owner = $this->owner($journal ?? $this->app->make(CurrentJournal::class)->get());

            return in_array($manifest, $this->app->make(Themes::class)->chosen($owner), true);
        }

        $journalId = match (true) {
            $manifest->siteWide => null,
            $journal instanceof Journal => $journal->id,
            default => $journal ?? $this->app->make(CurrentJournal::class)->id(),
        };

        return $this->settings($name, $journalId)->isEnabled();
    }

    /**
     * As if all plugins were switched on, to describe what there can be.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public function withAll(Closure $callback): mixed
    {
        $this->allActive = true;

        try {
            return $callback();
        } finally {
            $this->allActive = false;
        }
    }

    public function settings(string $name, Journal|int|null $journal = null): PluginSettings
    {
        $manifest = $this->find($name) ?? throw new InvalidArgumentException("The plugin [$name] is not installed.");

        return new PluginSettings(
            $this->app->make(PluginSettingsStore::class),
            $manifest,
            $this->fieldsOf($manifest, $journal),
            $journal instanceof Journal ? $journal->id : $journal,
        );
    }

    /**
     * What can be set.
     *
     * @return array<string, Field> by name
     */
    public function fieldsOf(Manifest $manifest, Journal|int|null $journal = null): array
    {
        $fields = $manifest->isTheme()
            ? $this->app->make(Themes::class)->optionsOf($manifest, $this->owner($journal))
            : $manifest->provider::settings();

        return array_column($fields, null, 'name');
    }

    private function owner(Journal|int|null $journal): Journal|Site
    {
        return (is_int($journal) ? Journal::find($journal) : $journal) ?? Site::current();
    }

    /** Null if the plugin is not installed or could not be loaded. */
    public function provider(string $name): ?Plugin
    {
        return $this->works($name) ? $this->providers[$name] ?? null : null;
    }

    /** Whether the plugin was loaded without an error. */
    public function works(string $name): bool
    {
        return $this->find($name) !== null && ! isset($this->failures[$name]);
    }

    /** Wrap a callback so that it runs only while the plugin is active. */
    public function whenActive(string $name, Closure $callback): Closure
    {
        return fn (mixed ...$arguments) => $this->isActive($name) ? $callback(...$arguments) : null;
    }

    /** @return array<string, string> by plugin name */
    public function failures(): array
    {
        return $this->failures;
    }

    private function fail(string $name, Throwable $exception): void
    {
        $this->failures[$name] = $exception->getMessage();
        report($exception);
    }
}

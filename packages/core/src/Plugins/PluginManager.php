<?php

namespace Pkp\Core\Plugins;

use Closure;
use Composer\Autoload\ClassLoader;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use InvalidArgumentException;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Website\Themes;
use RuntimeException;
use Throwable;

/**
 * Knows the installed plugins and which of them are active.
 *
 * Every installed plugin is booted once and registers all it has to offer.
 * Whether it takes effect is asked when it matters, for the context at hand.
 * So one queue worker can serve many contexts with different plugins, and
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

    /**
     * @param  string  $product  ojs, omp or ops. Plugins for others are as if they were not there
     * @param  string  ...$directories  that have the plugins, each in a directory of its own. With equal names the last one wins
     */
    public function __construct(private readonly Application $app, private readonly string $product, string ...$directories)
    {
        $this->directories = array_values($directories);
    }

    /** @param string ...$more directories that only tests have */
    public static function ofInstallation(Application $app, string ...$more): self
    {
        return new self($app, config('pkp.app'), ...config('pkp.plugins'), ...$more);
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
                $manifest = $this->read($file);

                if ($manifest !== null) {
                    $this->manifests[$manifest->name] = $manifest;
                }
            } catch (Throwable $exception) {
                $this->fail(basename(dirname($file)), $exception);
            }
        }

        return $this->manifests;
    }

    /**
     * @param  string  $file  a plugin.json, wherever it is
     * @return Manifest|null null if the plugin is for other applications
     *
     * @throws RuntimeException that says what is wrong with the file
     */
    public function read(string $file): ?Manifest
    {
        return Manifest::fromFile($file, $this->product);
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
                // If its routes failed, Laravel would take all that come later for a part of the group they are in.
                Closure::bind(fn () => $this->groupStack = [], $this->app->make(Router::class), Router::class)();
            }
        }
    }

    /**
     * Is the plugin switched on for this context, by default the current one?
     * A theme is while the website uses it, or a theme that is made from it.
     */
    public function isActive(string $name, Context|int|null $context = null): bool
    {
        $manifest = $this->find($name);

        if (! $manifest || isset($this->failures[$name])) {
            return false;
        }

        if ($this->allActive) {
            return true;
        }

        if ($manifest->isTheme()) {
            $owner = $this->owner($context ?? $this->app->make(CurrentContext::class)->get());

            return in_array($manifest, $this->app->make(Themes::class)->chosen($owner), true);
        }

        $contextId = match (true) {
            $manifest->siteWide => null,
            $context instanceof Context => $context->id,
            default => $context ?? $this->app->make(CurrentContext::class)->id(),
        };

        // The first half can find out that it does not work.
        return $this->settings($name, $contextId)->isEnabled() && $this->works($name);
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

    public function settings(string $name, Context|int|null $context = null): PluginSettings
    {
        $manifest = $this->find($name) ?? throw new InvalidArgumentException("The plugin [$name] is not installed.");

        return new PluginSettings(
            $this->app->make(PluginSettingsStore::class),
            $manifest,
            $this->fieldsOf($manifest, $context),
            $context instanceof Context ? $context->id : $context,
        );
    }

    /**
     * What can be set: nothing if the plugin does not work.
     *
     * @return array<string, Field> by name
     */
    public function fieldsOf(Manifest $manifest, Context|int|null $context = null): array
    {
        if (! $this->works($manifest->name)) {
            return [];
        }

        if ($manifest->isTheme()) {
            return array_column($this->app->make(Themes::class)->optionsOf($manifest, $this->owner($context)), null, 'name');
        }

        try {
            return array_column($manifest->provider::settings(), null, 'name');
        } catch (Throwable $exception) {
            $this->fail($manifest->name, $exception);

            return [];
        }
    }

    private function owner(Context|int|null $context): Context|Site
    {
        return (is_int($context) ? Context::find($context) : $context) ?? Site::current();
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

    /** @return list<string> directories with a plugin.json that says nothing useful. The reasons are in failures() */
    public function unreadable(): array
    {
        // Not in one line: all() is what finds them.
        $readable = $this->all();

        return array_map(strval(...), array_keys(array_diff_key($this->failures, $readable)));
    }

    /** Do without this plugin until the next request, and tell the administrators why. */
    public function fail(string $name, Throwable $exception): void
    {
        $this->failures[$name] = $exception->getMessage();
        report($exception);
    }
}

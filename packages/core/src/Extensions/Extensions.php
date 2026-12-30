<?php

namespace Pkp\Core\Extensions;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Website\OptionalParts;

/**
 * Implementations of the contracts through which the application is extended:
 * galley viewers, payment methods, reports, page blocks and so on.
 *
 * Core and plugins add theirs in the same way. all() gives those that apply to
 * the current context, in the order in which they were added. One that cannot
 * be made is left out and reported.
 */
final class Extensions
{
    /** @var array<class-string, list<array{class: class-string, plugin: ?string}>> */
    private array $added = [];

    public function __construct(
        private readonly Container $container,
        private readonly PluginManager $plugins,
        private readonly OptionalParts $parts,
    ) {}

    /**
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @param  class-string<T>  $class
     */
    public function add(string $contract, string $class, ?string $plugin = null): void
    {
        if (! is_a($class, $contract, true)) {
            throw new InvalidArgumentException("[$class] does not implement [$contract].");
        }

        $this->added[$contract][] = ['class' => $class, 'plugin' => $plugin];
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @return list<T>
     */
    public function all(string $contract): array
    {
        return array_values(array_filter(array_map(
            fn (string $class) => $this->parts->attempt(fn () => $this->container->make($class)),
            $this->classes($contract),
        )));
    }

    /**
     * The same for rules that forbid something: if one cannot be made, nobody can say that it is allowed, so this throws.
     *
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @return list<T>
     */
    public function allOrFail(string $contract): array
    {
        return array_map(fn (string $class) => $this->container->make($class), $this->classes($contract));
    }

    /**
     * @template T of object
     *
     * @param  class-string<T>  $contract
     * @return list<class-string<T>> of the core and of the active plugins
     */
    private function classes(string $contract): array
    {
        $active = array_filter(
            $this->added[$contract] ?? [],
            fn (array $entry) => $entry['plugin'] === null || $this->plugins->isActive($entry['plugin']),
        );

        /** @var list<class-string<T>> */
        return array_column($active, 'class');
    }

    /** The name of the plugin that has added it, null if it belongs to the core. */
    public function pluginOf(object $extension): ?string
    {
        return array_find(array_merge(...array_values($this->added)), fn (array $entry) => $entry['class'] === $extension::class)['plugin'] ?? null;
    }
}

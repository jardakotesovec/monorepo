<?php

namespace App\Extensions;

use App\Plugins\PluginManager;
use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

/**
 * Implementations of the contracts through which the application is extended:
 * galley viewers, payment methods, reports, page blocks and so on.
 *
 * Core and plugins add theirs in the same way. all() gives those that apply to
 * the current journal, in the order in which they were added.
 */
final class Extensions
{
    /** @var array<class-string, list<array{class: class-string, plugin: ?string}>> */
    private array $added = [];

    public function __construct(
        private readonly Container $container,
        private readonly PluginManager $plugins,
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
        $active = array_filter(
            $this->added[$contract] ?? [],
            fn (array $entry) => $entry['plugin'] === null || $this->plugins->isActive($entry['plugin']),
        );

        return array_map(fn (array $entry) => $this->container->make($entry['class']), array_values($active));
    }

    /** The name of the plugin that has added it, null if it belongs to the core. */
    public function pluginOf(object $extension): ?string
    {
        return array_find(array_merge(...array_values($this->added)), fn (array $entry) => $entry['class'] === $extension::class)['plugin'] ?? null;
    }
}

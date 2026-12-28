<?php

namespace App\Website;

use App\Plugins\PluginManager;
use Closure;
use Illuminate\Support\HtmlString;

/** Places on the public pages where plugins can show something of their own. See `<x-slot-for>` and Plugin::fill(). */
final class Slots
{
    /** @var array<string, list<array{plugin: ?string, view: string, data: ?Closure}>> */
    private array $filled = [];

    public function __construct(private readonly PluginManager $plugins) {}

    /** @param string|null $plugin null for what the application itself shows */
    public function fill(string $slot, ?string $plugin, string $view, ?Closure $data): void
    {
        $this->filled[$slot][] = ['plugin' => $plugin, 'view' => $view, 'data' => $data];
    }

    /** @param array<string, mixed> $given what the page tells about the place, e.g. the publication */
    public function render(string $slot, array $given): HtmlString
    {
        $html = '';

        foreach ($this->filled[$slot] ?? [] as ['plugin' => $plugin, 'view' => $view, 'data' => $data]) {
            if ($plugin !== null && ! $this->plugins->isActive($plugin)) {
                continue;
            }

            $variables = $data === null ? $given : $data(...$given);

            if ($variables !== null) {
                $html .= view($view, $variables)->render();
            }
        }

        return new HtmlString($html);
    }
}

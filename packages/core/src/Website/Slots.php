<?php

namespace Pkp\Core\Website;

use Closure;
use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use Pkp\Core\Plugins\PluginManager;

/** Places on the public pages where plugins can show something of their own. See `<x-slot-for>` and Plugin::fill(). */
final class Slots
{
    /** Those of every application. A name never changes, as plugins use it. */
    private const array NAMES = [
        'home.before', 'login.after', 'login.before', 'register.after', 'register.before', 'search.form', 'search.results.before', 'site.footer',
        'viewer.footer', 'work.actions', 'work.footer', 'work.main', 'work.reference', 'work.sidebar', 'work.summary',
    ];

    /** @var list<string> */
    private array $names = self::NAMES;

    /** @var array<string, list<array{plugin: ?string, view: string, data: ?Closure}>> */
    private array $filled = [];

    public function __construct(private readonly PluginManager $plugins, private readonly OptionalParts $parts) {}

    /** Further places on the pages of an application or a theme. For the register() of its provider. */
    public function offer(string ...$names): void
    {
        array_push($this->names, ...$names);
    }

    /** @param string|null $plugin null for what the application itself shows */
    public function fill(string $slot, ?string $plugin, string $view, ?Closure $data): void
    {
        if (! in_array($slot, $this->names, true)) {
            throw new InvalidArgumentException("There is no slot [$slot] here.");
        }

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

            $variables = $data === null ? $given : $this->parts->attempt(fn () => $data(...$given));

            if ($variables !== null) {
                $html .= $this->parts->render($view, $variables);
            }
        }

        return new HtmlString($html);
    }
}

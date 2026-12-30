<?php

namespace Pkp\Core\Website;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\HtmlString;
use Illuminate\View\Factory;
use Throwable;

/**
 * Parts that a page can do without: what plugins show in slots and blocks, and their classes for Extensions. If one fails,
 * it is left out and reported, and people get the rest of the page. Tests see the error.
 */
final readonly class OptionalParts
{
    public function __construct(private Application $app, private Factory $views) {}

    /** @param array<string, mixed> $data */
    public function render(string $view, array $data): HtmlString
    {
        return new HtmlString($this->attempt(fn () => $this->views->make($view, $data)->render()) ?? '');
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $part
     * @return T|null null also if it failed
     */
    public function attempt(Closure $part): mixed
    {
        $begun = $this->stateOfViews();

        try {
            return $part();
        } catch (Throwable $exception) {
            if ($this->app->runningUnitTests()) {
                throw $exception;
            }

            $this->restoreViews($begun);
            report($exception);

            return null;
        }
    }

    /**
     * The components and sections that the views around the part have begun. Laravel forgets them when any view fails.
     *
     * @return array<string, mixed>
     */
    private function stateOfViews(): array
    {
        return Closure::bind(fn () => get_object_vars($this), $this->views, Factory::class)();
    }

    /** @param array<string, mixed> $state */
    private function restoreViews(array $state): void
    {
        Closure::bind(function () use ($state) {
            foreach ($state as $name => $value) {
                $this->{$name} = $value;
            }
        }, $this->views, Factory::class)();
    }
}

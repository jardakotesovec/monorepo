<?php

namespace Pkp\Core\Console\Commands;

use Illuminate\Foundation\Console\ViewCacheCommand;
use Illuminate\Support\Collection;
use Illuminate\View\FileViewFinder;
use Pkp\Core\Website\Themes;

/** `php artisan view:cache`, a part of `optimize`, with the views of all themes. The framework knows only those of the application. */
final class CacheViews extends ViewCacheCommand
{
    public function __construct(private readonly Themes $themes)
    {
        parent::__construct();
    }

    public function handle(): void
    {
        $this->themes->applyAllViews();

        parent::handle();
    }

    /** The framework leaves out views-ojs beside views, as it takes it for a directory in there. */
    protected function paths(): Collection
    {
        $finder = $this->laravel->make('view')->getFinder();

        return $finder instanceof FileViewFinder
            ? collect([$finder->getPaths(), $finder->getHints()])->flatten()->unique()->values()
            : parent::paths();
    }
}

<?php

namespace Pkp\Core\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Foundation\Console\ViewCacheCommand;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Console\Commands\CacheViews;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Website\Blocks\Sidebar;
use Pkp\Core\Website\HeadComposer;
use Pkp\Core\Website\SiteComposer;
use Pkp\Core\Website\Slots;
use Pkp\Core\Website\Themes;

/** What every public site has, whatever is published there. */
final class ThemeServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Slots::class);
        $this->app->scoped(Themes::class);
        $this->app->extend(ViewCacheCommand::class, fn (ViewCacheCommand $command, Application $app) => $app->make(CacheViews::class));
    }

    public function boot(Extensions $extensions): void
    {
        View::composer(SiteComposer::VIEWS, SiteComposer::class);
        View::composer(HeadComposer::VIEW, HeadComposer::class);

        foreach ([
            Sidebar\InformationBlock::class,
            Sidebar\BrowseBlock::class,
            Sidebar\LanguagesBlock::class,
            Sidebar\MakeSubmissionBlock::class,
            Sidebar\DevelopedByBlock::class,
        ] as $block) {
            $extensions->add(SidebarBlock::class, $block);
        }
    }
}

<?php

namespace App\Providers;

use App\Website\Blocks\BrowseBlock;
use App\Website\Blocks\FeaturedBooksBlock;
use App\Website\Blocks\NewReleasesBlock;
use App\Website\MenuItems;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Extensions\Contracts\FileViewer;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Website\Blocks\Homepage\AboutBlock;
use Pkp\Core\Website\Blocks\Homepage\AnnouncementBlock;
use Pkp\Core\Website\Blocks\Homepage\ContextsBlock;
use Pkp\Core\Website\Blocks\Homepage\HighlightsBlock;
use Pkp\Core\Website\Blocks\Work;
use Pkp\Core\Website\HtmlViewer;
use Pkp\Core\Website\Slots;

/** The pages for readers: blocks and what menus can lead to. */
final class WebsiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Beside a chapter on its own page. The page of the book has the places that every work has.
        $this->callAfterResolving(Slots::class, fn (Slots $slots) => $slots->offer('chapter.actions'));
    }

    public function boot(Extensions $extensions): void
    {
        foreach ([HighlightsBlock::class, AnnouncementBlock::class, AboutBlock::class, ContextsBlock::class, FeaturedBooksBlock::class, NewReleasesBlock::class] as $block) {
            $extensions->add(HomepageBlock::class, $block);
        }
        // In place of the one of the core, which came before.
        $extensions->add(SidebarBlock::class, BrowseBlock::class);

        foreach ([MenuItems\Catalog::class, MenuItems\NewReleases::class, MenuItems\Series::class, MenuItems\Category::class] as $type) {
            $extensions->add(MenuItemType::class, $type);
        }

        $extensions->add(FileViewer::class, HtmlViewer::class);

        foreach ([
            Work\DatePublishedBlock::class,
            Work\VersionBlock::class,
            Work\DateSubmittedBlock::class,
            Work\DoiBlock::class,
            Work\KeywordsBlock::class,
            Work\CategoriesBlock::class,
            Work\DataAvailabilityBlock::class,
            Work\FundingStatementBlock::class,
            Work\FundersBlock::class,
            Work\LicenseBlock::class,
            Work\SectionBlock::class,
        ] as $block) {
            $extensions->add(WorkBlock::class, $block);
        }
    }
}

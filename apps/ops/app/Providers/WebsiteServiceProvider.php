<?php

namespace App\Providers;

use App\Website\ArchiveMenuItem;
use App\Website\Blocks\LatestPreprintsBlock;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Extensions\Contracts\FileViewer;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Website\Blocks\Homepage\AboutBlock;
use Pkp\Core\Website\Blocks\Homepage\AnnouncementBlock;
use Pkp\Core\Website\Blocks\Homepage\ContextsBlock;
use Pkp\Core\Website\Blocks\Homepage\HighlightsBlock;
use Pkp\Core\Website\Blocks\Work;
use Pkp\Core\Website\HtmlViewer;

/** The pages for readers: blocks and what menus can lead to. */
final class WebsiteServiceProvider extends ServiceProvider
{
    public function boot(Extensions $extensions): void
    {
        foreach ([HighlightsBlock::class, AnnouncementBlock::class, AboutBlock::class, ContextsBlock::class, LatestPreprintsBlock::class] as $block) {
            $extensions->add(HomepageBlock::class, $block);
        }
        $extensions->add(MenuItemType::class, ArchiveMenuItem::class);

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

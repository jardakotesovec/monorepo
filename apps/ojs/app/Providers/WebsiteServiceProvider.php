<?php

namespace App\Providers;

use App\Models\Issue;
use App\Website\Blocks\Article;
use App\Website\Blocks\Homepage;
use App\Website\Blocks\Sidebar\SubscriptionBlock;
use App\Website\MenuItems;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Extensions\Contracts\FileViewer;
use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Website\Blocks\Homepage\AboutBlock;
use Pkp\Core\Website\Blocks\Homepage\AnnouncementBlock;
use Pkp\Core\Website\Blocks\Homepage\HighlightsBlock;
use Pkp\Core\Website\Blocks\Work;
use Pkp\Core\Website\HtmlViewer;
use Pkp\Core\Website\Slots;
use Pkp\Core\Website\Themes;

/** The pages for readers: themes, blocks and slots. */
final class WebsiteServiceProvider extends ServiceProvider
{
    public function boot(Extensions $extensions): void
    {
        foreach ([
            AnnouncementBlock::class,
            HighlightsBlock::class,
            Homepage\IssueSummaryBlock::class,
            Homepage\LatestArticlesBlock::class,
            Homepage\LatestArticlesByCategoryBlock::class,
            Homepage\SearchBlock::class,
            Homepage\CategoriesBlock::class,
            Homepage\RecentIssuesBlock::class,
            AboutBlock::class,
            Homepage\IssueContentsBlock::class,
            Homepage\JournalsBlock::class,
        ] as $block) {
            $extensions->add(HomepageBlock::class, $block);
        }

        foreach ([
            MenuItems\CurrentIssueItem::class,
            MenuItems\ArchiveItem::class,
            MenuItems\SubscriptionsItem::class,
            MenuItems\MySubscriptionsItem::class,
        ] as $item) {
            $extensions->add(MenuItemType::class, $item);
        }

        $extensions->add(SidebarBlock::class, SubscriptionBlock::class);

        foreach ([
            Work\DatePublishedBlock::class,
            Work\VersionBlock::class,
            Work\DateSubmittedBlock::class,
            Article\CoverImageBlock::class,
            Work\DoiBlock::class,
            Work\KeywordsBlock::class,
            Work\CategoriesBlock::class,
            Work\DataAvailabilityBlock::class,
            Work\FundingStatementBlock::class,
            Work\FundersBlock::class,
            Work\LicenseBlock::class,
            Article\PeerReviewBlock::class,
            Work\PagesBlock::class,
            Article\IssueBlock::class,
            Work\SectionBlock::class,
            Article\ArticleNumberBlock::class,
            Article\MetricsBlock::class,
        ] as $block) {
            $extensions->add(WorkBlock::class, $block);
        }

        $extensions->add(FileViewer::class, HtmlViewer::class);

        $slots = $this->app->make(Slots::class);
        $identifiers = fn (Publication|Issue $item, Journal $journal) => $this->app->make(PublicIdentifiers::class)->of($item, $journal);
        $slots->fill('work.sidebar', null, 'components.public-identifiers', fn (WorkPage $work) => [
            'identifiers' => $identifiers($work->publication, $work->submission->context), 'heading' => 'h2',
        ]);
        $slots->fill('issue.header', null, 'components.public-identifiers', fn (Issue $issue) => ['identifiers' => $identifiers($issue, $issue->context)]);
    }
}

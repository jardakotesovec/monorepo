<?php

namespace App\Providers;

use App\Extensions\Contracts\ArticleBlock;
use App\Extensions\Contracts\GalleyViewer;
use App\Extensions\Contracts\HomepageBlock;
use App\Extensions\Contracts\SidebarBlock;
use App\Extensions\Extensions;
use App\Identifiers\PublicIdentifiers;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Queries\ArticlePage;
use App\Queries\PublicReviews;
use App\Website\Blocks\Article;
use App\Website\Blocks\Homepage;
use App\Website\Blocks\Sidebar;
use App\Website\HeadComposer;
use App\Website\HtmlGalleyViewer;
use App\Website\SiteComposer;
use App\Website\Slots;
use App\Website\Themes;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

/** The pages for readers: themes, blocks and slots. */
final class WebsiteServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Slots::class);
        $this->app->scoped(Themes::class);
        $this->app->scoped(PublicReviews::class);
    }

    public function boot(Extensions $extensions): void
    {
        View::composer(SiteComposer::VIEWS, SiteComposer::class);
        View::composer(HeadComposer::VIEW, HeadComposer::class);

        foreach ([
            Homepage\AnnouncementBlock::class,
            Homepage\HighlightsBlock::class,
            Homepage\IssueSummaryBlock::class,
            Homepage\LatestArticlesBlock::class,
            Homepage\LatestArticlesByCategoryBlock::class,
            Homepage\SearchBlock::class,
            Homepage\CategoriesBlock::class,
            Homepage\RecentIssuesBlock::class,
            Homepage\AboutBlock::class,
            Homepage\IssueContentsBlock::class,
            Homepage\JournalsBlock::class,
        ] as $block) {
            $extensions->add(HomepageBlock::class, $block);
        }

        foreach ([
            Sidebar\InformationBlock::class,
            Sidebar\BrowseBlock::class,
            Sidebar\LanguagesBlock::class,
            Sidebar\MakeSubmissionBlock::class,
            Sidebar\SubscriptionBlock::class,
            Sidebar\DevelopedByBlock::class,
        ] as $block) {
            $extensions->add(SidebarBlock::class, $block);
        }

        foreach ([
            Article\DatePublishedBlock::class,
            Article\VersionBlock::class,
            Article\DateSubmittedBlock::class,
            Article\CoverImageBlock::class,
            Article\DoiBlock::class,
            Article\KeywordsBlock::class,
            Article\CategoriesBlock::class,
            Article\DataAvailabilityBlock::class,
            Article\FundingStatementBlock::class,
            Article\FundersBlock::class,
            Article\LicenseBlock::class,
            Article\PeerReviewBlock::class,
            Article\PagesBlock::class,
            Article\IssueBlock::class,
            Article\SectionBlock::class,
            Article\ArticleNumberBlock::class,
            Article\MetricsBlock::class,
        ] as $block) {
            $extensions->add(ArticleBlock::class, $block);
        }

        $extensions->add(GalleyViewer::class, HtmlGalleyViewer::class);

        $slots = $this->app->make(Slots::class);
        $identifiers = fn (Publication|Issue $item, Journal $journal) => $this->app->make(PublicIdentifiers::class)->of($item, $journal);
        $slots->fill('article.sidebar', null, 'components.public-identifiers', fn (ArticlePage $article) => [
            'identifiers' => $identifiers($article->publication, $article->submission->journal), 'heading' => 'h2',
        ]);
        $slots->fill('issue.header', null, 'components.public-identifiers', fn (Issue $issue) => ['identifiers' => $identifiers($issue, $issue->journal)]);
    }
}

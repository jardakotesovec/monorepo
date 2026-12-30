<?php

namespace App\Providers;

use App\Counter\ReportsOfJournals;
use App\Identifiers\KindsOfJournals;
use App\Journal\FeaturesOfJournals;
use App\Journal\SettingsOfJournals;
use App\Oai\ArticlesForHarvesters;
use App\Payments\Fees;
use App\Publications\ArticleFacts;
use App\Publications\FilesOfArticles;
use App\Publications\ReleaseWithIssue;
use App\Queries\IssueFilter;
use App\Sitemap\IssuesInSitemap;
use App\Usage\UsageOfJournals;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Context\ContextFeatures;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Decisions\AuthorFee;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Oai\OaiSource;
use Pkp\Core\Publications\Release;
use Pkp\Core\Publications\WorkFacts;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Core\Queries\FurtherFilters;
use Pkp\Core\Sitemap\SitemapSource;
use Pkp\Core\Usage\UsageTables;

/**
 * What the core asks and only code of a journal system can answer, one line for each question. Their list with the reasons is
 * packages/core/tests/questions.php. Where the core has a usual answer, as AuthorMails, there is a line only for another one.
 */
final class TopicServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        AuthorFee::class => Fees::class,
        ContextFeatures::class => FeaturesOfJournals::class,
        CounterReports::class => ReportsOfJournals::class,
        DoiItems::class => KindsOfJournals::class,
        FurtherFilters::class => IssueFilter::class,
        IdentifiedKinds::class => KindsOfJournals::class,
        OaiSource::class => ArticlesForHarvesters::class,
        Release::class => ReleaseWithIssue::class,
        SettingsGroups::class => SettingsOfJournals::class,
        SitemapSource::class => IssuesInSitemap::class,
        UsageTables::class => UsageOfJournals::class,
        WorkFacts::class => ArticleFacts::class,
        WorkFiles::class => FilesOfArticles::class,
    ];
}

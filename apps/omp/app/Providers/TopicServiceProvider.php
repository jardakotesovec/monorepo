<?php

namespace App\Providers;

use App\Counter\ReportsOfPresses;
use App\Identifiers\KindsOfPresses;
use App\Oai\FormatsForHarvesters;
use App\Press\FeaturesOfPresses;
use App\Press\SettingsOfPresses;
use App\Publications\BookFacts;
use App\Publications\FilesOfBooks;
use App\Sitemap\CatalogInSitemap;
use App\Submissions\AskForWorkType;
use App\Usage\UsageOfPresses;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Context\ContextFeatures;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Oai\OaiSource;
use Pkp\Core\Publications\Release;
use Pkp\Core\Publications\ReleaseOnDate;
use Pkp\Core\Publications\WorkFacts;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Core\Sitemap\SitemapSource;
use Pkp\Core\Submissions\StartQuestions;
use Pkp\Core\Usage\UsageTables;

/**
 * What the core asks and only code of a press can answer, one line for each question. Their list with the reasons is
 * packages/core/tests/questions.php. Where the core has a usual answer, as AuthorMails, there is a line only for another one.
 */
final class TopicServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        ContextFeatures::class => FeaturesOfPresses::class,
        CounterReports::class => ReportsOfPresses::class,
        DoiItems::class => KindsOfPresses::class,
        IdentifiedKinds::class => KindsOfPresses::class,
        OaiSource::class => FormatsForHarvesters::class,
        Release::class => ReleaseOnDate::class,
        SettingsGroups::class => SettingsOfPresses::class,
        SitemapSource::class => CatalogInSitemap::class,
        StartQuestions::class => AskForWorkType::class,
        UsageTables::class => UsageOfPresses::class,
        WorkFacts::class => BookFacts::class,
        WorkFiles::class => FilesOfBooks::class,
    ];
}

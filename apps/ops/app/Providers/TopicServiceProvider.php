<?php

namespace App\Providers;

use App\Counter\ReportsOfServers;
use App\Identifiers\KindsOfServers;
use App\Mail\PreprintMails;
use App\Oai\PreprintsForHarvesters;
use App\Publications\FilesOfPreprints;
use App\Publications\PreprintFacts;
use App\Server\SettingsOfServers;
use App\Sitemap\PreprintsInSitemap;
use App\Usage\UsageOfServers;
use Illuminate\Support\ServiceProvider;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Counter\CounterReports;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Mail\AuthorMails;
use Pkp\Core\Oai\OaiSource;
use Pkp\Core\Publications\Release;
use Pkp\Core\Publications\ReleaseOnDate;
use Pkp\Core\Publications\WorkFacts;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Core\Sitemap\SitemapSource;
use Pkp\Core\Usage\UsageTables;

/**
 * What the core asks and only code of a preprint server can answer, one line for each question. Their list with the reasons is
 * packages/core/tests/questions.php. Where the core has a usual answer, as AuthorMails, there is a line only for another one.
 */
final class TopicServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        AuthorMails::class => PreprintMails::class,
        CounterReports::class => ReportsOfServers::class,
        DoiItems::class => KindsOfServers::class,
        IdentifiedKinds::class => KindsOfServers::class,
        OaiSource::class => PreprintsForHarvesters::class,
        Release::class => ReleaseOnDate::class,
        SettingsGroups::class => SettingsOfServers::class,
        SitemapSource::class => PreprintsInSitemap::class,
        UsageTables::class => UsageOfServers::class,
        WorkFacts::class => PreprintFacts::class,
        WorkFiles::class => FilesOfPreprints::class,
    ];
}

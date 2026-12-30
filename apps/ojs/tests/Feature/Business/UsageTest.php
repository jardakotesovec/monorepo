<?php

namespace Tests\Feature\Business;

use App\Enums\UsageType;
use App\Events\ContentViewed;
use App\Models\Issue;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\Client\Request;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Jobs\ProcessUsageLog;
use Pkp\Core\Jobs\UpdateGeoDatabase;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Testing\ChecksUsage;
use Pkp\Core\Usage\GeoDatabase;
use Pkp\Galleys\Galley;
use Tests\RefreshDatabase;
use Tests\TestCase;
use Throwable;

final class UsageTest extends TestCase
{
    use ChecksUsage, RefreshDatabase;

    private Journal $journal;

    private Publication $publication;

    private Galley $galley;

    private Filesystem $disk;

    private bool $isBroken = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->disk = Storage::fake('local');
        $this->withoutDefer();
        $this->travelTo('2026-03-10 12:00');
        $this->createSite();
        Site::current()->forceFill(['enable_geo_usage_stats' => 'country+region', 'enable_institution_usage_stats' => true])->save();
        $this->journal = Journal::factory()->create(['enable_geo_usage_stats' => 'country+region+city', 'enable_institution_usage_stats' => true]);
        $submission = Submission::factory()->for($this->journal)->create();
        $this->publication = Publication::factory()->for($submission)->create(['status' => PublicationStatus::Published, 'date_published' => '2026-01-01']);
        $this->galley = Galley::factory()->for($this->publication)->create([
            'submission_file_id' => SubmissionFile::factory()->for($submission)->create(['genre_id' => Genre::factory()->for($this->journal)->create()->id])->id,
        ]);
    }

    public function test_each_kind_of_visit_is_counted_once(): void
    {
        $this->assertEachVisitIsCountedOnce(UsageType::cases());
    }

    public function test_a_view_is_written_without_the_address(): void
    {
        $this->visit('203.0.113.7');
        event(ContentViewed::abstract($this->journal, $this->publication));

        $line = $this->disk->get('usageStats/usageEventLogs/usage_events_20260310.log');
        $entry = json_decode($line, true);
        $this->assertStringNotContainsString('203.0.113.7', $line);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $entry['ip']);
        $this->assertSame([UsageType::Abstract->value, $this->publication->submission_id, '2026-03-10 12:00:00'], [$entry['assocType'], $entry['submissionId'], $entry['time']]);
    }

    public function test_a_visitor_is_somebody_else_the_next_day(): void
    {
        $this->visit('203.0.113.7');
        event(ContentViewed::homepage($this->journal));
        event(ContentViewed::homepage($this->journal));
        touch($this->disk->path('usageStats/salt'), now()->getTimestamp());
        $this->travelTo('2026-03-11 00:00:01');
        event(ContentViewed::homepage($this->journal));

        $ips = fn (string $day) => array_map(fn (string $line) => json_decode($line, true)['ip'], explode("\n", trim($this->disk->get("usageStats/usageEventLogs/usage_events_$day.log"))));
        $today = $ips('20260310');
        $this->assertSame($today[0], $today[1]);
        $this->assertNotSame($today[0], $ips('20260311')[0]);
    }

    public function test_what_is_not_recorded(): void
    {
        $this->visit('203.0.113.7', ['HTTP_DNT' => '1']);
        event(ContentViewed::homepage($this->journal));
        $this->visit('203.0.113.7');
        event(ContentViewed::issue($this->journal, Issue::factory()->for($this->journal)->create()));
        $this->publication->forceFill(['status' => PublicationStatus::Queued]);
        event(ContentViewed::abstract($this->journal, $this->publication));

        $this->assertSame([], $this->disk->files('usageStats/usageEventLogs'));
    }

    public function test_institutions_are_recognised(): void
    {
        $institution = Institution::factory()->for($this->journal)->create();
        $institution->ipRanges()->save(InstitutionIpRange::fromText('203.0.113.0/24'));
        $this->visit('203.0.113.7');
        event(ContentViewed::homepage($this->journal));

        $this->assertSame([$institution->id], json_decode($this->disk->get('usageStats/usageEventLogs/usage_events_20260310.log'), true)['institutionIds']);
    }

    public function test_a_journal_can_only_want_to_know_less_than_the_site(): void
    {
        $level = function (string $site, ?string $journal) {
            Site::current()->enable_geo_usage_stats = $site;
            $this->journal->enable_geo_usage_stats = $journal;

            return GeoDatabase::levelOf($this->journal);
        };

        $this->assertSame([2, 1, 0, 0], [
            $level('country+region', 'country+region+city'), $level('country+region', 'country'),
            $level('country+region', 'disabled'), $level('disabled', 'country'),
        ]);
        // One that never chose anything follows the site.
        $this->assertSame([2, 0], [$level('country+region', null), $level('disabled', null)]);
    }

    public function test_a_log_is_counted(): void
    {
        $institution = Institution::factory()->for($this->journal)->create();
        $issue = Issue::factory()->for($this->journal)->create();
        $this->log('20260309', [
            ['10:00:00', 'a', UsageType::Homepage],
            // Three clicks one after the other are one, and the last one stays.
            ['10:00:00', 'a', UsageType::Abstract],
            ['10:00:20', 'a', UsageType::Abstract],
            ['10:00:45', 'a', UsageType::Abstract],
            ['10:01:16', 'a', UsageType::Abstract],
            ['10:59:59', 'a', UsageType::Galley, ['country' => 'CA', 'region' => 'BC', 'institutionIds' => [$institution->id, 999999]]],
            ['11:00:40', 'a', UsageType::Galley, ['country' => 'CA', 'region' => 'BC']],
            ['11:00:41', 'b', UsageType::Galley, ['country' => 'CZ']],
            ['12:00:00', 'b', UsageType::SupplementaryFile],
            ['13:00:00', 'b', UsageType::IssueContents, ['issueId' => $issue->id, 'submissionId' => null]],
            // Not counted
            ['14:00:00', 'c', UsageType::Galley, ['userAgent' => 'Googlebot/2.1']],
            ['14:00:00', 'c', UsageType::Galley, ['submissionId' => 999999]],
            ['14:00:00', '203.0.113.7', UsageType::Galley],
        ], 'nonsense');

        $this->process();

        $this->assertSame(1, (int) DB::table('metrics_context')->sum('metric'));
        $this->assertSame(1, (int) DB::table('metrics_issue')->where('issue_id', $issue->id)->whereNull('issue_galley_id')->sum('metric'));
        $views = DB::table('metrics_submission')->pluck('metric', 'assoc_type');
        $this->assertEquals([UsageType::Abstract->value => 2, UsageType::Galley->value => 3, UsageType::SupplementaryFile->value => 1], $views->all());
        $row = (array) DB::table('metrics_counter_submission_daily')->sole(['metric_investigations', 'metric_investigations_unique', 'metric_requests', 'metric_requests_unique']);
        // a at 10, a at 11, b at 11, b at 12
        $this->assertEquals([6, 4, 3, 3], array_values($row));
        $this->assertSame([$institution->id], DB::table('metrics_counter_submission_institution_daily')->pluck('institution_id')->all());
        $this->assertEquals(['CA' => 2, 'CZ' => 1], DB::table('metrics_submission_geo_daily')->pluck('metric', 'country')->all());
        $this->assertSame(0, DB::table('usage_stats_total_temporary_records')->count() + DB::table('usage_stats_institution_temporary_records')->count());
        // By month
        $this->assertEquals([202603, 6], array_values((array) DB::table('metrics_counter_submission_monthly')->sole(['month', 'metric_investigations'])));
        $this->disk->assertExists('usageStats/archive/usage_events_20260309.log');
        $this->disk->assertMissing('usageStats/usageEventLogs/usage_events_20260309.log');
    }

    public function test_only_what_is_faster_than_thirty_seconds_is_a_double_click(): void
    {
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract], ['10:00:30', 'a', UsageType::Abstract], ['10:00:59', 'a', UsageType::Abstract]]);

        $this->process();

        $this->assertSame(2, (int) DB::table('metrics_submission')->sum('metric'));
    }

    public function test_counting_again_changes_nothing(): void
    {
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract], ['10:10:00', 'a', UsageType::Galley, ['country' => 'CA']]]);
        $this->process();
        $numbers = $this->numbers();

        $this->process(['--month' => '202603', '--force' => true]);
        $this->process(['--month' => '202603', '--force' => true]);

        $this->assertSame($numbers, $this->numbers());
        $this->assertContains(1, $numbers);
    }

    public function test_the_log_of_today_waits(): void
    {
        $this->log('20260310', [['10:00:00', 'a', UsageType::Abstract]]);

        $this->process();

        $this->disk->assertExists('usageStats/usageEventLogs/usage_events_20260310.log');
        $this->assertDatabaseCount('metrics_submission', 0);
    }

    public function test_a_log_stays_if_something_goes_wrong(): void
    {
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract]]);
        DB::beforeExecuting(function (string $query) {
            throw_if($this->isBroken && str_contains($query, 'metrics_submission_geo_daily'), new \RuntimeException('Broken'));
        });

        $this->isBroken = true;
        try {
            $this->process();
        } catch (Throwable) {
        }
        $this->disk->assertExists('usageStats/usageEventLogs/usage_events_20260309.log');
        $this->assertDatabaseCount('metrics_submission', 0);

        $this->isBroken = false;
        $this->process();
        $this->assertDatabaseCount('metrics_submission', 1);
    }

    public function test_a_second_worker_does_not_count_along(): void
    {
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract]]);
        $job = new ProcessUsageLog('usage_events_20260309.log', 'usageStats/usageEventLogs/usage_events_20260309.log');
        $lock = Cache::lock(new WithoutOverlapping('usage_events_20260309.log')->getLockKey($job), 60);
        $lock->get();

        dispatch_sync($job);
        $this->assertDatabaseCount('metrics_submission', 0);

        $lock->release();
        dispatch_sync($job);
        $this->assertDatabaseCount('metrics_submission', 1);
    }

    public function test_the_days_of_a_month_are_deleted_two_months_later(): void
    {
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract, ['country' => 'CA']]]);
        $this->process();
        $this->travelTo('2026-04-30 01:00');
        $this->process();
        $this->assertDatabaseCount('metrics_counter_submission_daily', 1);

        $this->travelTo('2026-05-01 01:00');
        $this->process();
        $this->process();
        $this->assertDatabaseCount('metrics_counter_submission_daily', 0);
        $this->assertDatabaseCount('metrics_submission_geo_daily', 0);
        $this->assertDatabaseCount('metrics_counter_submission_monthly', 1);
        $this->assertDatabaseCount('metrics_submission_geo_monthly', 1);
        $this->assertDatabaseCount('metrics_submission', 1);

        // A log that turns up now would replace the month.
        $this->log('20260308', [['10:00:00', 'a', UsageType::Abstract]]);
        $this->process();
        $this->assertDatabaseCount('metrics_submission', 1);
        $this->disk->assertExists('usageStats/reject/usage_events_20260308.log');
    }

    public function test_logs_are_compressed_and_can_be_read_again(): void
    {
        Site::current()->forceFill(['compress_stats_logs' => true])->save();
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract]]);
        $this->process();
        $this->disk->assertExists('usageStats/archive/usage_events_20260309.log.gz');
        DB::table('metrics_submission')->delete();

        $this->process(['--month' => '202603', '--force' => true]);

        $this->assertDatabaseCount('metrics_submission', 1);
    }

    public function test_nothing_counts_before_the_start_of_counter_5(): void
    {
        Site::current()->forceFill(['counter_r5_start_date' => '2026-03-10'])->save();
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract]]);

        $this->process();

        $this->assertDatabaseCount('metrics_submission', 0);
        $this->disk->assertExists('usageStats/reject/usage_events_20260309.log');
    }

    public function test_without_a_start_it_is_the_installation_of_3_4(): void
    {
        $versions = InstalledVersion::factory()->state(['product_type' => 'core', 'product' => 'ojs2', 'current' => false, 'revision' => 0, 'build' => 0]);
        $versions->create(['major' => 3, 'minor' => 3, 'date_installed' => '2022-01-01']);
        $versions->create(['major' => 3, 'minor' => 4, 'date_installed' => '2026-03-10']);
        $versions->create(['major' => 3, 'minor' => 5, 'date_installed' => '2026-03-20']);
        $this->assertSame('2026-03-10', Site::current()->counterStart());
        $this->log('20260309', [['10:00:00', 'a', UsageType::Abstract]]);

        $this->process();

        $this->assertDatabaseCount('metrics_submission', 0);
    }

    public function test_the_database_of_places_is_replaced_only_by_a_good_one(): void
    {
        $this->disk->put(GeoDatabase::FILE, 'old');
        Http::fake(['download.db-ip.com/*' => Http::response(gzencode('not a database'))]);

        $this->assertThrows(fn () => app()->call([new UpdateGeoDatabase, 'handle']));

        Http::assertSent(fn (Request $request) => $request->url() === 'https://download.db-ip.com/free/dbip-city-lite-2026-03.mmdb.gz');
        $this->assertSame('old', $this->disk->get(GeoDatabase::FILE));
        $this->assertSame([GeoDatabase::FILE], $this->disk->files('usageStats'));
    }

    /** @param array<string, mixed> $options */
    private function process(array $options = []): void
    {
        $this->artisan('ojs:usage:process', $options)->run();
    }

    /** @param array<string, string> $headers */
    private function visit(string $ip, array $headers = []): void
    {
        $this->app->instance('request', \Illuminate\Http\Request::create('/index.php/x', server: ['REMOTE_ADDR' => $ip, 'HTTP_USER_AGENT' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0', ...$headers]));
    }

    /** @param list<array{0: string, 1: string, 2: UsageType, 3?: array<string, mixed>}> $visits */
    private function log(string $day, array $visits, string ...$lines): void
    {
        foreach ($visits as $visit) {
            [$time, $visitor, $type] = $visit;
            $lines[] = json_encode([
                'time' => substr($day, 0, 4).'-'.substr($day, 4, 2).'-'.substr($day, 6)." $time",
                'ip' => strlen($visitor) === 1 ? hash('sha256', $visitor) : $visitor, 'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0', 'canonicalUrl' => 'https://x',
                'assocType' => $type->value, 'contextId' => $this->journal->id, 'submissionId' => $this->publication->submission_id,
                'representationId' => $type === UsageType::Abstract ? null : $this->galley->id,
                'submissionFileId' => $type === UsageType::Abstract ? null : $this->galley->submission_file_id,
                'fileType' => $type === UsageType::Abstract ? null : 2, 'country' => null, 'region' => null, 'city' => null, 'institutionIds' => [], 'version' => '3.5.0.0',
                'issueId' => null, 'issueGalleyId' => null, ...$visit[3] ?? [],
            ]);
        }

        $this->disk->put("usageStats/usageEventLogs/usage_events_$day.log", implode("\n", $lines)."\n");
    }

    /** @return list<int> */
    private function numbers(): array
    {
        return collect(['metrics_submission', 'metrics_counter_submission_daily', 'metrics_counter_submission_monthly', 'metrics_submission_geo_daily', 'metrics_submission_geo_monthly'])
            ->flatMap(fn (string $table) => [DB::table($table)->count(), (int) DB::table($table)->sum(str_contains($table, 'counter') ? 'metric_investigations' : 'metric')])->all();
    }
}

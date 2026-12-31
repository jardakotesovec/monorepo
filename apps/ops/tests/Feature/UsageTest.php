<?php

namespace Tests\Feature;

use App\Enums\UsageType;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Jobs\SendStatisticsReport;
use Pkp\Core\Mail\News\StatisticsReport;
use Pkp\Core\Testing\ChecksUsage;
use Pkp\Galleys\Galley;
use Tests\TestCase;

/** What readers open, from the page to the reports. Numbers of the same log in 3.6: compare/run.sh ops --usage */
final class UsageTest extends TestCase
{
    use ChecksUsage;

    private const string LOG = 'usageStats/usageEventLogs/usage_events_%s.log';

    private Filesystem $disk;

    private Galley $galley;

    protected function setUp(): void
    {
        // Before the people of the server get their roles.
        Carbon::setTestNow('2026-03-10 12:00');
        parent::setUp();
        $this->withoutDefer();
        $genre = $this->server->genres()->where('supplementary', false)->where('dependent', false)->value('genre_id');
        $this->as($this->editor);
        $galley = $this->postJson($this->toPublication('galleys'), ['label' => 'PDF', 'locale' => 'en'])->assertCreated()->json('data.id');
        $this->addFile('galley', 'Moss.pdf', ['galleyId' => $galley, 'genreId' => $genre]);
        $this->patchJson($this->toPublication(), ['relationStatus' => 'published', 'vorDoi' => 'https://doi.org/10.1234/moss'])->assertOk();
        $this->postJson($this->toPublication('publish'))->assertOk();
        $this->publication()->update(['date_published' => '2025-05-05']);
        $this->galley = $this->publication()->galleys()->sole();
        $this->disk = Storage::disk('local');
        $this->guest();
    }

    public function test_c6_what_readers_open_is_in_the_log(): void
    {
        $preprint = "/moss/preprint/%s/{$this->submission->id}";

        foreach (['/moss', sprintf($preprint, 'view'), sprintf($preprint, 'download')."/{$this->galley->galley_id}"] as $address) {
            $this->get($address)->assertOk();
        }
        // Who does not want it, and what only the server sees.
        $this->get('/moss', ['DNT' => '1'])->assertOk();
        $this->as($this->editor)->postJson($this->toPublication('unpublish'))->assertOk();
        $this->get(sprintf($preprint, 'view'))->assertOk();

        $entries = array_map(fn (string $line) => json_decode($line, true), explode("\n", trim((string) $this->disk->get(sprintf(self::LOG, '20260310')))));
        $this->assertSame([UsageType::Homepage->value, UsageType::Preprint->value, UsageType::Galley->value], array_column($entries, 'assocType'));
        $this->assertSame([null, $this->submission->id, $this->submission->id], array_column($entries, 'submissionId'));
        $this->assertSame([null, null, $this->galley->galley_id], array_column($entries, 'representationId'));
        $this->assertSame([null, null, $this->galley->submission_file_id], array_column($entries, 'submissionFileId'));
    }

    public function test_c6_a_log_is_counted_for_the_server_and_its_preprints(): void
    {
        $this->countVisits();

        $this->assertSame([1], DB::table('metrics_context')->pluck('metric')->all());
        $this->assertSame([UsageType::Galley->value => 2, UsageType::Preprint->value => 3], DB::table('metrics_submission')->orderBy('assoc_type')->pluck('metric', 'assoc_type')->all());
        foreach (['daily', 'monthly'] as $table) {
            $this->assertEquals(
                ['metric_investigations' => 5, 'metric_investigations_unique' => 3, 'metric_requests' => 2, 'metric_requests_unique' => 2],
                (array) DB::table("metrics_counter_submission_$table")->sole(['metric_investigations', 'metric_investigations_unique', 'metric_requests', 'metric_requests_unique']),
            );
        }
    }

    public function test_c6_each_kind_of_visit_is_counted_once(): void
    {
        $this->assertEachVisitIsCountedOnce(UsageType::cases());
    }

    public function test_c6_the_reports_of_counter_are_those_of_a_server(): void
    {
        $this->countVisits();
        $url = '/api/v2/servers/moss/sushi';
        $dates = 'begin_date=2026-03&customer_id=0&end_date=2026-03';
        $this->travelTo('2026-04-10');
        $all = [['Metric_Type' => 'Total_Item_Investigations', 'Count' => 5], ['Metric_Type' => 'Unique_Item_Investigations', 'Count' => 3], ['Metric_Type' => 'Total_Item_Requests', 'Count' => 2], ['Metric_Type' => 'Unique_Item_Requests', 'Count' => 2]];

        $this->getJson("$url/reports")->assertJsonPath('*.Report_ID', ['PR', 'PR_P1', 'IR']);
        $this->getJson("$url/reports/pr?$dates")->assertJsonPath('Report_Items.*.Platform', ['Moss Preprints'])->assertJsonPath('Report_Items.0.Performance.0.Instance', $all);
        $this->getJson("$url/reports/pr_p1?$dates")->assertJsonPath('Report_Items.0.Performance.0.Instance', array_slice($all, 2));
        $this->getJson("$url/reports/ir?$dates&attributes_to_show=Article_Version|YOP")
            ->assertJsonPath('Report_Items.*.Title', ['On moss'])->assertJsonPath('Report_Items.0.Publisher', 'Moss Preprints')
            ->assertJsonPath('Report_Items.0.YOP', '2025')->assertJsonPath('Report_Items.0.Performance.0.Instance', $all);
        $this->getJson("$url/reports/tr?$dates")->assertNotFound();
        $this->get("/moss/api/v1/stats/sushi/reports/ir?$dates")->assertStatus(308)->assertRedirect("$url/reports/ir?$dates");
    }

    public function test_a_report_of_thousands_of_preprints_is_read_while_it_is_written(): void
    {
        $this->countVisits();
        $ids = range(100001, 100600);
        $copy = function (string $table, array $where, callable $changes) use ($ids) {
            $row = (array) DB::table($table)->where($where)->first();
            DB::table($table)->insert(array_map(fn (int $id) => [...$row, ...$changes($id)], $ids));
        };
        $copy('submissions', ['submission_id' => $this->submission->id], fn (int $id) => ['submission_id' => $id, 'current_publication_id' => null]);
        $copy('publications', ['publication_id' => $this->publication()->id], fn (int $id) => ['publication_id' => $id, 'submission_id' => $id]);
        DB::table('submissions')->whereIn('submission_id', $ids)->update(['current_publication_id' => DB::raw('submission_id')]);
        $copy('metrics_counter_submission_monthly', ['submission_id' => $this->submission->id], fn (int $id) => ['metrics_counter_submission_monthly_id' => $id, 'submission_id' => $id]);
        $this->travelTo('2026-04-10');
        set_time_limit(600);

        $report = $this->getJson('/api/v2/servers/moss/sushi/reports/ir?begin_date=2026-03&customer_id=0&end_date=2026-03')->assertOk()->assertStreamed();
        $this->assertSame('0', ini_get('max_execution_time'), 'It would be cut off when it takes longer than a page.');

        // MySQL goes on counting after the ids of the last run.
        $all = [$this->submission->id, ...$ids];
        sort($all);
        $this->assertSame($all, array_map(fn (string $id) => (int) preg_replace('/^.*\D/', '', $id), $report->json('Report_Items.*.Item_ID.0.Value')));
    }

    public function test_c6_the_team_sees_the_statistics(): void
    {
        $this->countVisits();
        $url = '/api/v2/servers/moss/statistics';
        $this->getJson("$url/publications")->assertUnauthorized();
        $this->as($this->author)->getJson("$url/publications")->assertForbidden();

        $this->as($this->manager)->getJson("$url/publications")->assertOk()
            ->assertJsonPath('data.0.views', ['total' => 5, 'abstract' => 3, 'files' => 2, 'pdf' => 2, 'html' => 0, 'jats' => 0, 'other' => 0]);
        $this->getJson("$url/publications/files")->assertJsonPath('data.*.views', [2]);
        $this->getJson("$url/context")->assertJsonPath('data.views', 1);
        // Nobody reviews or accepts on a server.
        $this->getJson("$url/editorial")->assertJsonPath('data.rows.*.key', [
            'submissionsReceived', 'submissionsDeclined', 'submissionsPublished', 'submissionsSkipped', 'submissionsInProgress', 'submissionsImported',
        ]);
        $this->getJson("$url/users")->assertJsonPath('data.roles.*.role', ['manager', 'sectionEditor', 'assistant', 'author', 'reader']);
        $this->getJson("$url/reports")->assertJsonPath('data.*.name', ['counter', 'users']);
        $this->travelTo('2026-04-10');
        $this->assertStringContainsString('"On moss"', $this->get("$url/reports/counter?report=ir&startDate=2026-03-01&endDate=2026-03-31")->streamedContent());
    }

    public function test_c6_the_letter_of_the_month_tells_what_was_posted(): void
    {
        Mail::fake();
        $this->submission->update(['date_submitted' => '2026-02-03']);
        $this->publication()->update(['date_published' => '2026-02-05']);

        SendStatisticsReport::dispatchSync($this->server, '2026-02');

        Mail::assertQueued(StatisticsReport::class, fn (StatisticsReport $mail) => $mail->hasTo($this->manager->email)
            && [$mail->newSubmissions(), $mail->acceptedSubmissions()] === ['1', '1']);
    }

    /** Two readers. The first one clicks twice. */
    private function countVisits(): void
    {
        $file = ['submissionId' => $this->submission->id, 'submissionFileId' => $this->galley->submission_file_id, 'representationId' => $this->galley->galley_id, 'fileType' => UsageFileType::Pdf];
        $lines = [];

        foreach ([
            ['10:00:00', 'a', UsageType::Homepage, ['submissionId' => null]],
            ['10:03:00', 'a', UsageType::Preprint, []], ['10:03:10', 'a', UsageType::Preprint, []], ['10:30:00', 'a', UsageType::Preprint, []],
            ['10:31:00', 'a', UsageType::Galley, $file],
            ['11:00:00', 'a', UsageType::Preprint, []], ['11:30:00', 'b', UsageType::Galley, $file],
        ] as [$time, $reader, $type, $about]) {
            $lines[] = json_encode([
                'time' => "2026-03-09 $time", 'ip' => hash('sha256', $reader), 'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0', 'canonicalUrl' => 'https://x',
                'assocType' => $type->value, 'contextId' => $this->server->id, 'submissionId' => $this->submission->id,
                'representationId' => null, 'submissionFileId' => null, 'fileType' => null,
                'country' => 'CA', 'region' => null, 'city' => null, 'institutionIds' => [], 'version' => '3.6.0.0', ...$about,
            ]);
        }

        $this->disk->put(sprintf(self::LOG, '20260309'), implode("\n", $lines)."\n");
        $this->artisan('ops:usage:process')->assertSuccessful();
    }
}

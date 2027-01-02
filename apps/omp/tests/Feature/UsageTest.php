<?php

namespace Tests\Feature;

use App\Enums\PressDecision;
use App\Enums\UsageType;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\ChecksUsage;
use Tests\TestCase;

/** What readers open, from the page to the reports. Numbers of the same log in 3.6: compare/run.sh omp --usage */
final class UsageTest extends TestCase
{
    use ChecksUsage;

    private const string LOG = 'usageStats/usageEventLogs/usage_events_%s.log';

    private Filesystem $disk;

    private Series $series;

    private PublicationFormat $format;

    /** @var list<Chapter> */
    private array $chapters;

    /** @var array{whole: int, chapter: int} files */
    private array $files;

    protected function setUp(): void
    {
        // Before the people of the press get their roles.
        Carbon::setTestNow('2026-03-10 12:00');
        parent::setUp();
        $this->withoutDefer();
        $this->series = Series::create(['press_id' => $this->press->id, 'path' => 'plants', 'seq' => 1, 'title' => ['en' => 'Plants']]);
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $this->publication()->update(['abstract' => ['en' => '<p>Moss is green.</p>'], 'series_id' => $this->series->id]);
        $author = Contributor::factory()->create(['publication_id' => $this->publication()->id]);
        $this->chapters = [$this->addChapter('Liverworts', $author), $this->addChapter('Hornworts', $author)];
        $this->format = $this->addFormat('PDF');
        $this->as($this->manager);
        $genre = ['genreId' => $this->press->genres()->where('supplementary', false)->where('dependent', false)->value('genre_id'), 'publicationFormatId' => $this->format->id];
        $this->files = [
            'whole' => $this->addFile('galley', 'Whole.pdf', $genre),
            'chapter' => $this->addFile('galley', 'Liverworts.pdf', [...$genre, 'chapterId' => $this->chapters[0]->id]),
        ];
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();
        $this->publication()->update(['date_published' => '2025-05-05']);
        $this->disk = Storage::disk('local');
        $this->guest();
    }

    public function test_c6_what_readers_open_is_in_the_log(): void
    {
        $this->chapters[0]->update(['has_page' => true]);
        $book = "moss/catalog/%s/{$this->submission->id}";
        $download = sprintf($book, 'download')."/{$this->format->id}";

        foreach (['moss', 'moss/catalog', 'moss/catalog/series/plants', sprintf($book, 'book'), sprintf($book, 'book')."/chapter/{$this->chapters[0]->id}", "$download/{$this->files['whole']}", "$download/{$this->files['chapter']}"] as $address) {
            $this->get("/$address")->assertOk();
        }
        // Who does not want it, what is not there, and what only the press sees.
        $this->get('/moss', ['DNT' => '1'])->assertOk();
        $this->get('/moss/catalog/series/animals')->assertNotFound();
        $this->as($this->manager)->postJson($this->toPublication('unpublish'))->assertOk();
        $this->get('/'.sprintf($book, 'book'))->assertOk();

        $entries = array_map(fn (string $line) => json_decode($line, true), explode("\n", trim((string) $this->disk->get(sprintf(self::LOG, '20260310')))));
        $about = fn (string $name) => array_column($entries, $name);
        $id = $this->submission->id;
        $this->assertSame([UsageType::Homepage->value, UsageType::Homepage->value, UsageType::Series->value, UsageType::Book->value, UsageType::Chapter->value, UsageType::File->value, UsageType::File->value], $about('assocType'));
        $this->assertSame([null, null, $this->series->id, null, null, null, null], $about('seriesId'));
        $this->assertSame([null, null, null, $id, $id, $id, $id], $about('submissionId'));
        $this->assertSame([null, null, null, null, $this->chapters[0]->id, null, $this->chapters[0]->id], $about('chapterId'));
        $this->assertSame([null, null, null, null, null, $this->files['whole'], $this->files['chapter']], $about('submissionFileId'));
    }

    public function test_c6_a_log_is_counted_for_the_press_its_series_books_and_chapters(): void
    {
        $this->countVisits();

        $rows = fn (string $table, string ...$columns) => DB::table($table)->orderByRaw(implode(', ', $columns))->get($columns)->map(fn (object $row) => array_map(intval(...), array_values((array) $row)))->all();
        $this->assertSame([[2]], $rows('metrics_context', 'metric'));
        $this->assertSame([[$this->series->id, 1]], $rows('metrics_series', 'series_id', 'metric'));
        $this->assertSame([
            [UsageType::File->value, 0, 3], [UsageType::File->value, $this->chapters[0]->id, 2], [UsageType::File->value, $this->chapters[1]->id, 1],
            [UsageType::Chapter->value, $this->chapters[0]->id, 1], [UsageType::Book->value, 0, 2],
        ], DB::table('metrics_submission')->orderBy('assoc_type')->orderByRaw('coalesce(chapter_id, 0)')->get(['assoc_type', 'chapter_id', 'metric'])->map(fn (object $row) => [(int) $row->assoc_type, (int) $row->chapter_id, (int) $row->metric])->all());

        // The chapters are items of their own, and the title is everything together: one reader within one hour.
        $expected = [
            'metric_book_investigations' => 5, 'metric_book_investigations_unique' => 2, 'metric_book_requests' => 3, 'metric_book_requests_unique' => 2,
            'metric_chapter_investigations' => 4, 'metric_chapter_investigations_unique' => 3, 'metric_chapter_requests' => 3, 'metric_chapter_requests_unique' => 3,
            'metric_title_investigations_unique' => 3, 'metric_title_requests_unique' => 3,
        ];
        foreach (['metrics_counter_submission_daily', 'metrics_counter_submission_monthly'] as $table) {
            $this->assertEquals($expected, (array) DB::table($table)->sole(array_keys($expected)), $table);
        }
    }

    public function test_c6_each_kind_of_visit_is_counted_once(): void
    {
        $this->assertEachVisitIsCountedOnce(UsageType::cases());
    }

    public function test_c6_the_reports_of_counter_are_those_of_a_press(): void
    {
        $this->countVisits();
        $url = '/api/v2/presses/moss/sushi';
        $dates = 'begin_date=2026-03&customer_id=0&end_date=2026-03';
        $this->travelTo('2026-04-10');
        $numbers = fn (string $report) => collect($this->getJson("$url/reports/$report")->assertOk()->json('Report_Items'))
            ->mapWithKeys(fn (array $item) => [$item['Section_Type'] ?? 'Title' => array_column($item['Performance'][0]['Instance'], 'Count', 'Metric_Type')])->all();
        $all = [
            'Total_Item_Investigations' => 9, 'Unique_Item_Investigations' => 5, 'Total_Item_Requests' => 6, 'Unique_Item_Requests' => 5,
            'Unique_Title_Investigations' => 3, 'Unique_Title_Requests' => 3,
        ];

        $this->getJson("$url/reports")->assertJsonPath('*.Report_ID', ['PR', 'PR_P1', 'TR', 'TR_B3']);
        $this->assertSame(['Title' => $all], $numbers("pr?$dates"));
        $this->assertSame(['Title' => array_filter($all, fn (string $name) => str_ends_with($name, 'Requests'), ARRAY_FILTER_USE_KEY)], $numbers("pr_p1?$dates"));
        $this->assertSame(['Title' => $all], $numbers("tr_b3?$dates"));
        $this->assertSame(['Title' => $all], $numbers("tr?$dates"));
        $this->assertSame([
            'Book' => ['Total_Item_Investigations' => 5, 'Unique_Item_Investigations' => 2, 'Total_Item_Requests' => 3, 'Unique_Item_Requests' => 2],
            'Chapter' => ['Total_Item_Investigations' => 4, 'Unique_Item_Investigations' => 3, 'Total_Item_Requests' => 3, 'Unique_Item_Requests' => 3],
            'Title' => ['Unique_Title_Investigations' => 3, 'Unique_Title_Requests' => 3],
        ], $numbers("tr?$dates&attributes_to_show=Section_Type"));
        $this->assertSame(['Chapter' => ['Total_Item_Requests' => 3]], $numbers("tr?$dates&attributes_to_show=Section_Type&section_type=Chapter&metric_type=Total_Item_Requests"));

        $this->getJson("$url/reports/tr?$dates&attributes_to_show=YOP|Access_Type")
            ->assertJsonPath('Report_Items.0.Title', 'On moss')->assertJsonPath('Report_Items.0.YOP', '2025')->assertJsonPath('Report_Items.0.Access_Type', 'OA_Gold');
        $this->getJson("$url/reports/tr?$dates&item_id={$this->submission->id}")->assertJsonCount(1, 'Report_Items');
        $this->getJson("$url/reports/tr?$dates&yop=2020-2024")->assertJsonCount(0, 'Report_Items');
        $this->getJson("$url/reports/ir?$dates")->assertNotFound();
        $this->get("/moss/api/v1/stats/sushi/reports/tr_b3?$dates")->assertStatus(308)->assertRedirect("$url/reports/tr_b3?$dates");
    }

    public function test_c6_editors_see_the_statistics(): void
    {
        $this->countVisits();
        $url = '/api/v2/presses/moss/statistics';
        $this->getJson("$url/publications")->assertUnauthorized();

        $this->as($this->manager)->getJson("$url/publications?sectionIds[]={$this->series->id}")->assertOk()
            ->assertJsonPath('data.0.views', ['total' => 8, 'abstract' => 2, 'files' => 6, 'pdf' => 6, 'html' => 0, 'jats' => 0, 'other' => 0]);
        $this->assertStringContainsString("Series,\"All Series\"\n", $this->get("$url/publications", ['Accept' => 'text/csv'])->streamedContent());
        $this->publication()->update(['series_id' => null]);
        $this->series->delete();
        $this->assertStringNotContainsString('Series', $this->get("$url/publications", ['Accept' => 'text/csv'])->streamedContent());
        $this->getJson("$url/publications/timeline?type=file&interval=month")->assertJsonPath('meta.total', 6);
        $this->getJson("$url/publications/files")->assertJsonPath('data.*.views', [3, 3]);
        $this->getJson("$url/publications/countries")->assertNotFound();
        Site::current()->forceFill(['enable_geo_usage_stats' => 'country'])->save();
        $this->press->forceFill(['enable_geo_usage_stats' => 'country'])->save();
        $this->getJson("$url/publications/countries")->assertJsonPath('data.0.country', 'CA');
        $this->getJson("$url/context")->assertJsonPath('data.views', 2);
        $this->getJson("$url/issues")->assertNotFound();
        $this->getJson("$url/counter")->assertOk()->assertJsonCount(4, 'data.reports');
        $this->getJson("$url/reports")->assertJsonPath('data.*.name', ['counter', 'books', 'reviews', 'users']);
        $this->travelTo('2026-04-10');
        $this->assertStringContainsString('"On moss"', $this->get("$url/reports/counter?report=tr_b3&startDate=2026-03-01&endDate=2026-03-31")->streamedContent());
    }

    public function test_c6_the_work_of_the_editors_is_counted_for_both_reviews_and_by_series(): void
    {
        $this->submission->update(['date_submitted' => '2025-05-01']);
        $refused = Submission::factory()->create(['context_id' => $this->press->id, 'date_submitted' => '2026-03-01', 'status' => SubmissionStatus::Declined]);
        Decision::factory()->for($refused)->create(['decision' => PressDecision::DeclineInternal, 'date_decided' => '2026-03-02']);
        $url = '/api/v2/presses/moss/statistics';
        $totals = fn (string $query) => array_column($this->getJson("$url/editorial$query")->assertOk()->json('data.rows'), 'total', 'key');
        $this->as($this->manager);

        $all = $totals('');
        $this->assertSame([2, 1, 0, 1], [$all['submissionsReceived'], $all['submissionsDeclined'], $all['submissionsDeclinedDeskReject'], $all['submissionsDeclinedPostReview']]);
        $inSeries = $totals("?sectionIds[]={$this->series->id}");
        $this->assertSame([1, 0], [$inSeries['submissionsReceived'], $inSeries['submissionsDeclined']]);
        $this->getJson("$url/editorial")->assertJsonPath('data.activeByStage.*.stage', ['submission', 'internalReview', 'review', 'copyediting', 'production']);
        $this->getJson("$url/users")->assertJsonPath('data.roles.*.role', ['manager', 'sectionEditor', 'assistant', 'author', 'reviewer', 'reader']);
    }

    /** Two readers open the book, its chapters and their files. The first one clicks twice. */
    private function countVisits(): void
    {
        [$liverworts, $hornworts] = array_column($this->chapters, 'id');
        $whole = ['submissionFileId' => $this->files['whole'], 'representationId' => $this->format->id];
        $part = ['submissionFileId' => $this->files['chapter'], 'representationId' => $this->format->id];
        $lines = [];

        foreach ([
            ['10:00:00', 'a', UsageType::Homepage], ['10:00:05', 'a', UsageType::Homepage], ['10:01:00', 'a', UsageType::Homepage],
            ['10:02:00', 'a', UsageType::Series, ['seriesId' => $this->series->id]],
            ['10:03:00', 'a', UsageType::Book],
            ['10:03:10', 'a', UsageType::Book],
            ['10:04:00', 'a', UsageType::File, $whole], ['10:05:00', 'a', UsageType::File, $whole],
            ['10:06:00', 'a', UsageType::Chapter, ['chapterId' => $liverworts]],
            ['10:07:00', 'a', UsageType::File, [...$part, 'chapterId' => $liverworts]],
            ['10:08:00', 'a', UsageType::File, [...$part, 'chapterId' => $hornworts]],
            ['11:00:00', 'a', UsageType::Book], ['11:00:10', 'a', UsageType::File, $whole],
            ['11:30:00', 'b', UsageType::File, [...$part, 'chapterId' => $liverworts]],
            // Not of a press
            ['12:00:00', 'b', UsageType::Chapter], ['12:00:00', 'b', UsageType::Series],
        ] as $visit) {
            [$time, $reader, $type] = $visit;
            $lines[] = json_encode([
                'time' => "2026-03-09 $time", 'ip' => hash('sha256', $reader), 'userAgent' => 'Mozilla/5.0 (X11; Linux x86_64) Firefox/140.0', 'canonicalUrl' => 'https://x',
                'assocType' => $type->value, 'contextId' => $this->press->id,
                'submissionId' => in_array($type, [UsageType::Homepage, UsageType::Series], true) ? null : $this->submission->id,
                'representationId' => null, 'submissionFileId' => null, 'fileType' => $type === UsageType::File ? UsageFileType::Pdf : null,
                'country' => 'CA', 'region' => null, 'city' => null, 'institutionIds' => [], 'version' => '3.6.0.0', 'chapterId' => null, 'seriesId' => null, ...$visit[3] ?? [],
            ]);
        }

        $this->disk->put(sprintf(self::LOG, '20260309'), implode("\n", $lines)."\n");
        $this->artisan('omp:usage:process')->assertSuccessful();
    }
}

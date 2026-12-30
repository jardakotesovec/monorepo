<?php

namespace Tests\Feature\Business;

use App\Enums\IssueAccess;
use App\Models\Issue;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionCounterMetric;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionCounterMetric;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class CounterTest extends TestCase
{
    use RefreshDatabase;

    private const string DATES = 'begin_date=2026-01&end_date=2026-02';

    private Journal $journal;

    private Submission $first;

    private Submission $second;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->travelTo('2026-03-10 12:00');
        $this->journal = Journal::factory()->create([
            'path' => 'ajx', 'name' => ['en' => 'Journal of X'], 'publisher_institution' => 'Press', 'online_issn' => '1234-5679', 'publishing_mode' => PublishingMode::Subscription,
        ]);
        $this->url = '/api/v2/journals/ajx/sushi';
        $this->first = $this->publish('First', '2025-10-30');
        $this->second = $this->publish('Second', '2025-12-01', IssueAccess::Subscription);
        $this->use($this->first, 202601, 10, 8, 5, 4);
        $this->use($this->first, 202602, 1, 1, 0, 0);
        $this->use($this->second, 202602, 3, 2, 2, 1);
    }

    public function test_status_members_and_the_list_of_reports(): void
    {
        $institution = Institution::factory()->for($this->journal)->create(['name' => ['en' => 'Library']]);

        $this->getJson("$this->url/status")->assertOk()->assertJsonPath('Service_Active', true);
        $this->getJson("$this->url/members?customer_id=0")->assertExactJson([['Customer_ID' => 0, 'Name' => 'The World']]);
        $this->getJson("$this->url/members?customer_id=$institution->id")->assertExactJson([
            ['Customer_ID' => $institution->id, 'Name' => 'Library', 'Institution_ID' => [['Type' => 'Proprietary', 'Value' => "ajx:$institution->id"]]],
        ]);
        $this->getJson("$this->url/members")->assertStatus(400)->assertJsonPath('Code', 1030);
        $this->getJson("$this->url/members?customer_id=".Institution::factory()->create()->id)->assertStatus(400)->assertJsonPath('Code', 1030);
        $this->getJson("$this->url/reports")->assertJsonPath('*.Path', ['reports/pr', 'reports/pr_p1', 'reports/tr', 'reports/tr_j3', 'reports/ir', 'reports/ir_a1']);
        $this->getJson("$this->url/reports/xx?customer_id=0&".self::DATES)->assertNotFound();
    }

    public function test_the_platform(): void
    {
        $this->getJson("$this->url/reports/pr?customer_id=0&".self::DATES)->assertOk()
            ->assertJsonMissingPath('Report_Header.Exceptions')
            ->assertJsonPath('Report_Header.Report_Filters.1', ['Name' => 'End_Date', 'Value' => '2026-02-28'])
            ->assertJsonPath('Report_Items.0.Platform', 'Journal of X')
            ->assertJsonPath('Report_Items.0.Performance.1', [
                'Period' => ['Begin_Date' => '2026-02-01', 'End_Date' => '2026-02-28'],
                'Instance' => [
                    ['Metric_Type' => 'Total_Item_Investigations', 'Count' => 4], ['Metric_Type' => 'Unique_Item_Investigations', 'Count' => 3],
                    ['Metric_Type' => 'Total_Item_Requests', 'Count' => 2], ['Metric_Type' => 'Unique_Item_Requests', 'Count' => 1],
                ],
            ]);
        $this->getJson("$this->url/reports/pr?granularity=Totals&metric_type=Total_Item_Requests&customer_id=0&".self::DATES)
            ->assertJsonPath('Report_Items.0.Performance', [['Period' => ['Begin_Date' => '2026-01-01', 'End_Date' => '2026-02-28'], 'Instance' => [['Metric_Type' => 'Total_Item_Requests', 'Count' => 7]]]]);
        $this->getJson("$this->url/reports/pr_p1?customer_id=0&".self::DATES)->assertJsonCount(2, 'Report_Items.0.Performance.0.Instance');
    }

    public function test_the_journal_by_access_and_year(): void
    {
        $this->getJson("$this->url/reports/tr_j3?customer_id=0&".self::DATES)->assertOk()
            ->assertJsonPath('Report_Items.*.Access_Type', ['Controlled', 'OA_Gold'])
            ->assertJsonPath('Report_Items.0.Performance.0.Instance.0.Count', 3);
        $this->publish('Third', '2026-01-01');
        $this->use($this->publish('Fourth', '2024-01-01'), 202602, 7, 7, 0, 0);
        $report = "$this->url/reports/tr?attributes_to_show=YOP&granularity=Totals&customer_id=0&".self::DATES;
        $this->getJson($report)->assertJsonPath('Report_Items.*.YOP', ['2024', '2025'])->assertJsonPath('Report_Items.*.Performance.0.Instance.0.Count', [7, 14]);
        $this->getJson("$report&yop=2020-2024|2026")->assertJsonPath('Report_Items.*.YOP', ['2024']);
        $this->getJson("$report&yop=20255")->assertJsonPath('Report_Header.Exceptions.0.Code', 3060);
    }

    public function test_the_articles(): void
    {
        Contributor::factory()->for($this->first->currentPublication)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace'], 'orcid' => 'https://orcid.org/0000-0001']);
        Contributor::factory()->for($this->first->currentPublication)->create(['given_name' => ['en' => 'Alan'], 'family_name' => ['en' => 'Turing'], 'orcid' => null]);

        $items = $this->getJson("$this->url/reports/ir_a1?customer_id=0&".self::DATES)->assertOk()->json('Report_Items');
        $this->assertSame(['First', 'Second'], array_column($items, 'Title'));
        $this->assertSame(['Total_Item_Requests', 'Unique_Item_Requests'], array_column($items[0]['Performance'][0]['Instance'], 'Metric_Type'));
        $this->assertCount(1, $items[0]['Performance']);
        $this->assertSame([['Type' => 'Author', 'Name' => 'Ada Lovelace', 'Identifier' => 'https://orcid.org/0000-0001'], ['Type' => 'Author', 'Name' => 'Alan Turing']], $items[0]['Item_Contributors']);
        $this->assertSame('Journal of X', $items[0]['Item_Parent']['Item_Name']);
        $this->getJson("$this->url/reports/ir?item_id={$this->second->id}&customer_id=0&".self::DATES)->assertJsonPath('Report_Items.*.Title', ['Second']);
    }

    public function test_what_is_no_longer_published_does_not_end_the_report(): void
    {
        $this->first->currentPublication->update(['status' => PublicationStatus::Queued]);

        $this->getJson("$this->url/reports/ir?customer_id=0&".self::DATES)->assertJsonPath('Report_Items.*.Title', ['Second']);
    }

    public function test_the_table(): void
    {
        $response = $this->get("$this->url/reports/ir_a1?customer_id=0&".self::DATES, ['Accept' => 'text/tab-separated-values'])->assertOk();
        $lines = array_map(fn (string $line) => str_getcsv($line, "\t", escape: ''), explode("\n", trim($response->streamedContent())));

        $this->assertStringStartsWith('text/tab-separated-values', $response->headers->get('Content-Type'));
        $this->assertSame(['Report_ID', 'IR_A1'], $lines[1]);
        $this->assertSame(['Metric_Type', 'Reporting_Period_Total', 'Jan-2026', 'Feb-2026'], array_slice($lines[13], -4));
        $this->assertSame(['Total_Item_Requests', '5', '5', '0'], array_slice($lines[14], -4));
        $this->assertCount(18, $lines);
        $this->assertSame(count($lines[13]), count($lines[14]));
    }

    /** For the title report the journal is the item. */
    public function test_the_table_of_the_title_report_is_about_the_same_item_as_its_json(): void
    {
        $report = fn (int $id) => "$this->url/reports/tr?item_id=$id&granularity=Totals&customer_id=0&".self::DATES;
        $table = fn (int $id) => $this->get($report($id), ['Accept' => 'text/tab-separated-values'])->assertOk()->streamedContent();
        $another = $this->journal->id + 1000;

        $this->getJson($report($this->journal->id))->assertJsonPath('Report_Items.0.Title', 'Journal of X');
        $this->assertStringContainsString("Total_Item_Investigations\t14", $table($this->journal->id));
        $this->getJson($report($another))->assertJsonPath('Report_Items', []);
        $this->assertStringNotContainsString('Total_Item_Investigations', $table($another));
    }

    public function test_an_institution(): void
    {
        $institution = Institution::factory()->for($this->journal)->create();
        InstitutionCounterMetric::factory()->create([
            'context_id' => $this->journal->id, 'submission_id' => $this->first->id, 'institution_id' => $institution->id, 'month' => 202601,
            'metric_investigations' => 2, 'metric_investigations_unique' => 1, 'metric_requests' => 0, 'metric_requests_unique' => 0,
        ]);

        $this->getJson("$this->url/reports/pr?customer_id=$institution->id&".self::DATES)->assertJsonPath('Report_Items.0.Performance.0.Instance.0.Count', 2);
    }

    public function test_dates(): void
    {
        $get = fn (string $begin, string $end) => $this->getJson("$this->url/reports/pr?customer_id=0&begin_date=$begin&end_date=$end");

        $get('2026-02', '2026-02')->assertOk()->assertJsonCount(1, 'Report_Items.0.Performance');
        $get('2026-02', '2026-01')->assertStatus(400)->assertJsonPath('Code', 3020);
        $get('2026-02-30', '2026-03-01')->assertStatus(400)->assertJsonPath('Code', 3020);
        $get('2026-03', '2026-04')->assertStatus(400)->assertJsonPath('Code', 3020);
        $get('2026-02', '2026-04')->assertJsonPath('Report_Header.Exceptions.0.Code', 3031);
        // The first article is of the end of October, so the first whole month is November.
        $get('2025-11', '2026-02')->assertJsonMissingPath('Report_Header.Exceptions');
        $get('2025-10', '2026-02')->assertJsonPath('Report_Header.Exceptions.0.Code', 3032)->assertJsonPath('Report_Header.Report_Filters.0.Value', '2025-11-01');
        $get('2025-01', '2025-02')->assertOk()->assertJsonPath('Report_Header.Exceptions.1.Code', 3030)->assertJsonPath('Report_Items', []);
        $get('2026-01-05', '2026-02-28')->assertJsonPath('Report_Header.Exceptions.0.Code', 1);
        $this->getJson("$this->url/reports/pr")->assertStatus(400)->assertJsonPath('Code', 1030);
        $this->getJson("$this->url/reports/pr?colour=red&customer_id=0&".self::DATES)->assertJsonPath('Report_Header.Exceptions.0.Code', 3050);
    }

    public function test_the_journal_can_keep_its_reports(): void
    {
        $this->journal->forceFill(['is_sushi_api_public' => false])->save();
        $this->getJson("$this->url/status")->assertUnauthorized()->assertJsonPath('detail', 'Login required.');

        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson("$this->url/reports")->assertForbidden();
        // Whoever sees the other statistics does not see these.
        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->getJson("$this->url/reports")->assertForbidden();
        $this->getJson('/api/v2/journals/ajx/statistics/counter')->assertForbidden();
        $this->getJson('/api/v2/journals/ajx/statistics/users')->assertOk();
        $this->assertNotContains('viewCounterReports', $this->getJson('/api/v2/journals/ajx/me')->json('data.permissions'));
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal));
        $this->getJson("$this->url/reports")->assertOk();
        $this->getJson('/api/v2/journals/ajx/statistics/counter')->assertOk();

        $this->journal->forceFill(['is_sushi_api_public' => true])->save();
        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->getJson('/api/v2/journals/ajx/statistics/counter')->assertOk();
        $this->assertContains('viewCounterReports', $this->getJson('/api/v2/journals/ajx/me')->json('data.permissions'));
    }

    public function test_the_form_refuses_what_makes_no_sense(): void
    {
        $table = ['Accept' => 'text/tab-separated-values, application/problem+json;q=0.5'];
        $url = "$this->url/reports/ir?customer_id=0&".self::DATES;

        $this->get("$url&yop=20-24", $table)->assertStatus(422)->assertJsonPath('errors.yop.0', 'YOP format is not valid.');
        $this->get("$url&item_id=999999", $table)->assertStatus(422)->assertJsonPath('errors.item_id.0', 'The submission ID does not exist.');
        $this->get("$url&yop=2020|2022-2024", $table)->assertOk();
        // A program gets its report with a warning.
        $this->getJson("$url&yop=20-24")->assertOk();
    }

    public function test_the_addresses_of_earlier_versions(): void
    {
        $this->get('/ajx/api/v1/stats/sushi/reports/pr?customer_id=0')->assertStatus(308)->assertRedirect('/api/v2/journals/ajx/sushi/reports/pr?customer_id=0');
    }

    private function publish(string $title, string $date, IssueAccess $access = IssueAccess::Open): Submission
    {
        $submission = Submission::factory()->for($this->journal)->create();
        $submission->currentPublication->update([
            'title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => $date,
            'issue_id' => Issue::factory()->published()->for($this->journal)->create(['access_status' => $access])->id,
        ]);

        return $submission;
    }

    private function use(Submission $submission, int $month, int $investigations, int $uniqueInvestigations, int $requests, int $uniqueRequests): void
    {
        SubmissionCounterMetric::factory()->for($submission)->create([
            'month' => $month, 'metric_investigations' => $investigations, 'metric_investigations_unique' => $uniqueInvestigations,
            'metric_requests' => $requests, 'metric_requests_unique' => $uniqueRequests,
        ]);
    }
}

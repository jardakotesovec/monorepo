<?php

namespace Tests\Feature\Business;

use App\Enums\UsageType;
use App\Models\Issue;
use App\Models\IssueMetric;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Jobs\SendStatisticsReport;
use Pkp\Core\Mail\News\StatisticsReport;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\ContextMetric;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\SubmissionGeoMetric;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Models\UserGroup;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class StatisticsTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite()->forceFill(['enable_geo_usage_stats' => 'country+region'])->save();
        $this->travelTo('2026-03-10 12:00');
        $this->journal = Journal::factory()->create(['enable_geo_usage_stats' => 'country+region+city']);
        $this->url = "/api/v2/journals/{$this->journal->path}/statistics";
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal));
    }

    public function test_articles(): void
    {
        $first = $this->publish('First');
        $second = $this->publish('Second');
        $this->read($first, UsageType::Abstract, 5, '2026-02-01');
        $this->read($first, UsageType::Galley, 2, '2026-02-01', UsageFileType::Pdf);
        $this->read($first, UsageType::Galley, 1, '2026-02-02', UsageFileType::WordProcessor);
        $this->read($first, UsageType::SupplementaryFile, 9, '2026-02-02');
        $this->read($second, UsageType::Abstract, 20, '2026-02-28');
        $this->read($second, UsageType::Abstract, 100, '2026-03-01');
        $this->read(Submission::factory()->for($this->journal)->create(), UsageType::Abstract, 3, '2026-02-01');
        $this->read(Submission::factory()->create(), UsageType::Abstract, 3, '2026-02-01');

        $this->getJson("$this->url/publications?startDate=2026-02-01&endDate=2026-02-28")->assertOk()
            ->assertJsonPath('data.*.submissionId', [$second->id, $first->id])
            ->assertJsonPath('data.1.views', ['total' => 8, 'abstract' => 5, 'files' => 3, 'pdf' => 2, 'html' => 0, 'jats' => 0, 'other' => 1])
            ->assertJsonPath('meta.startDate', '2026-02-01')->assertJsonPath('meta.total', 2);
        $this->getJson("$this->url/publications?search=first")->assertJsonPath('data.*.submissionId', [$first->id])
            ->assertJsonPath('meta.startDate', '2026-01-01')->assertJsonPath('meta.endDate', '2026-03-09');
        $this->getJson("$this->url/publications?sectionIds[]={$second->currentPublication->section_id}")->assertJsonPath('data.*.submissionId', [$second->id]);
        $this->getJson("$this->url/publications?submissionIds[]=$first->id&sort=views")->assertJsonCount(1, 'data');

        $second->currentPublication->update(['title' => ['en' => 'Second\\Half']]);
        $this->getJson("$this->url/publications?search=".urlencode('second\\half'))->assertJsonPath('data.*.submissionId', [$second->id]);
        $second->currentPublication->update(['title' => ['en' => 'Second']]);

        $csv = $this->get("$this->url/publications?search=second&sectionIds[]={$second->currentPublication->section_id}", ['Accept' => 'text/csv'])->assertOk()
            ->assertDownload('stats_submissions_2026-03-10T12-00_00.csv')->streamedContent();
        $this->assertStringContainsString("Date Range,2026-01-01 to 2026-03-09\nSections,{$second->currentPublication->section->title}\nIssues,All Issues\nSearch Phrase,second\n\nID,Title,Authors", str_replace('"', '', $csv));
        $this->assertStringContainsString("$second->id,Second,,2026-01-01,120,120,0", $csv);
    }

    public function test_timelines_have_no_gaps(): void
    {
        $article = $this->publish('First');
        $this->read($article, UsageType::Abstract, 5, '2026-01-31');
        $this->read($article, UsageType::Abstract, 6, '2026-02-02');

        $this->getJson("$this->url/publications/timeline?startDate=2026-01-31&endDate=2026-02-02")->assertOk()
            ->assertExactJson(['data' => [['date' => '2026-01-31', 'value' => 5], ['date' => '2026-02-01', 'value' => 0], ['date' => '2026-02-02', 'value' => 6]],
                'meta' => ['startDate' => '2026-01-31', 'endDate' => '2026-02-02', 'total' => 11]]);
        $this->getJson("$this->url/publications/timeline?interval=month")->assertJsonPath('data.*.date', ['2026-01', '2026-02', '2026-03'])->assertJsonPath('data.*.value', [5, 6, 0]);
        $this->getJson("$this->url/publications/timeline?type=file")->assertJsonPath('meta.total', 0);
        $this->assertStringContainsString('2026-02,6', $this->get("$this->url/publications/timeline?interval=month", ['Accept' => 'text/csv'])->streamedContent());
    }

    public function test_files(): void
    {
        $article = $this->publish('First');
        $file = SubmissionFile::factory()->for($article)->create(['name' => ['en' => 'article.pdf']]);
        $this->read($article, UsageType::Galley, 2, '2026-02-01', UsageFileType::Pdf, ['submission_file_id' => $file->id]);

        $this->getJson("$this->url/publications/files")->assertOk()
            ->assertJson(['data' => [['submissionFileId' => $file->id, 'name' => ['en' => 'article.pdf'], 'isPrimary' => true, 'views' => 2]]]);
        $this->assertStringContainsString('article.pdf', $this->get("$this->url/publications/files", ['Accept' => 'text/csv'])->streamedContent());
    }

    public function test_places_as_exact_as_the_site_records_them(): void
    {
        $article = $this->publish('First');
        SubmissionGeoMetric::factory()->for($article)->create(['country' => 'CA', 'region' => 'BC', 'month' => 202602, 'metric' => 4, 'metric_unique' => 3]);
        SubmissionGeoMetric::factory()->for($article)->create(['country' => 'CA', 'region' => 'ON', 'month' => 202602, 'metric' => 1, 'metric_unique' => 1]);

        $this->getJson("$this->url/publications/countries?startDate=2026-02-05&endDate=2026-02-06")->assertOk()
            ->assertJson(['data' => [['country' => 'CA', 'countryName' => 'Canada', 'region' => null, 'views' => 5, 'uniqueViews' => 4]], 'meta' => ['startDate' => '2026-02-01', 'endDate' => '2026-02-28']]);
        $this->getJson("$this->url/publications/regions")->assertJsonPath('data.*.region', ['BC', 'ON']);
        $this->getJson("$this->url/publications/cities")->assertNotFound();
        $this->getJson("$this->url/publications")->assertJsonPath('meta.places', 'region');

        SubmissionGeoMetric::factory()->for($article)->create(['country' => 'US', 'region' => '', 'month' => 202602, 'metric' => 2, 'metric_unique' => 1]);
        $this->assertStringContainsString("Region,Country,Total,Unique\n\"British Columbia\",Canada,4,3\nunknown,\"United States\",2,1\n",
            $this->get("$this->url/publications/regions", ['Accept' => 'text/csv'])->streamedContent());
    }

    public function test_issues_and_the_journal(): void
    {
        $issue = Issue::factory()->published()->for($this->journal)->create(['title' => ['en' => 'Spring'], 'show_title' => true, 'volume' => 40, 'number' => '2', 'year' => 2025, 'date_published' => '2026-01-01']);
        IssueMetric::factory()->for($issue)->create(['date' => '2026-02-01', 'metric' => 7]);
        IssueMetric::factory()->create(['date' => '2026-02-01']);
        ContextMetric::factory()->for($this->journal)->create(['date' => '2026-03-08', 'metric' => 3]);
        ContextMetric::factory()->create(['date' => '2026-03-08', 'metric' => 3]);

        $this->getJson("$this->url/issues?search=spring")->assertOk()->assertJsonCount(1, 'data')
            ->assertJson(['data' => [['issueId' => $issue->id, 'views' => ['total' => 7, 'contents' => 7, 'galleys' => 0]]]]);
        $this->getJson("$this->url/issues?search=autumn")->assertJsonCount(0, 'data');
        // The number alone, or as it is written on the page.
        foreach (['40', 'Vol. 40', '41'] as $index => $search) {
            $this->getJson("$this->url/issues?search=$search")->assertJsonCount($index < 2 ? 1 : 0, 'data');
        }
        $this->getJson("$this->url/issues/timeline?interval=month")->assertJsonPath('data.1', ['date' => '2026-02', 'value' => 7]);
        $this->assertStringContainsString('Spring', $this->get("$this->url/issues", ['Accept' => 'text/csv'])->streamedContent());
        $this->getJson("$this->url/context")->assertJsonPath('data.views', 3);
        $this->assertStringEndsWith(",{$this->journal->name},3\n", str_replace('"', '', $this->get("$this->url/context", ['Accept' => 'text/csv'])->streamedContent()));
        $this->getJson("$this->url/context/timeline")->assertJsonPath('data', [['date' => '2026-03-08', 'value' => 3], ['date' => '2026-03-09', 'value' => 0]]);
    }

    public function test_which_days_can_be_asked_for(): void
    {
        foreach (['endDate=2026-03-10' => 'endDate', 'startDate=2000-12-31' => 'startDate', 'startDate=1.2.2026' => 'startDate', 'startDate=2026-02-02&endDate=2026-02-01' => 'endDate', 'interval=week' => 'interval'] as $query => $field) {
            $this->getJson("$this->url/publications/timeline?$query")->assertUnprocessable()->assertJsonValidationErrors($field);
        }
    }

    public function test_the_work_of_the_editors(): void
    {
        $this->submit('2024-05-01', SubmissionStatus::Queued);
        $this->submit('2025-02-01', SubmissionStatus::Queued, [[DecisionType::SendToReview, '2025-02-03'], [DecisionType::Accept, '2025-02-11']], WorkflowStage::Copyediting);
        $this->submit('2025-03-01', SubmissionStatus::Declined, [[DecisionType::InitialDecline, '2025-03-05']]);
        $this->submit('2026-01-01', SubmissionStatus::Declined, [[DecisionType::SendToReview, '2026-01-02'], [DecisionType::Decline, '2026-01-31']]);
        // The last moment of the period
        $this->submit('2026-01-31 23:30', SubmissionStatus::Queued, [], WorkflowStage::Review);
        // Declined, then taken back: never declined.
        $this->submit('2026-01-05', SubmissionStatus::Queued, [[DecisionType::InitialDecline, '2026-01-06'], [DecisionType::RevertInitialDecline, '2026-01-07']]);
        // A draft counts from the day when it was started.
        StageAssignment::factory()->for(Submission::factory()->for($this->journal)->draft()->create())->create(['date_assigned' => '2026-01-20']);
        StageAssignment::factory()->for(Submission::factory()->for($this->journal)->draft()->create())->create(['date_assigned' => '2026-02-20']);
        $this->submit('2026-01-10', SubmissionStatus::Published)->currentPublication->update(['status' => PublicationStatus::Published, 'date_published' => '1999-01-01']);
        Submission::factory()->create();

        $data = $this->getJson("$this->url/editorial?startDate=2026-01-01&endDate=2026-01-31")->assertOk()
            ->assertJsonPath('data.activeByStage', [['stage' => 'submission', 'count' => 2], ['stage' => 'review', 'count' => 1], ['stage' => 'copyediting', 'count' => 1], ['stage' => 'production', 'count' => 0]])
            ->json('data.rows');
        $rows = array_column($data, null, 'key');
        $this->assertSame([
            'submissionsReceived', 'submissionsAccepted', 'submissionsDeclined', 'submissionsDeclinedDeskReject', 'submissionsDeclinedPostReview',
            'submissionsPublished', 'submissionsSkipped', 'submissionsInProgress', 'submissionsImported', 'daysToDecision', 'daysToAccept', 'daysToReject',
            'acceptanceRate', 'declineRate', 'declinedDeskRate', 'declinedReviewRate',
        ], array_keys($rows));
        $this->assertSame([null, 'submissionsDeclined'], [$rows['submissionsDeclined']['partOf'], $rows['submissionsDeclinedDeskReject']['partOf']]);
        $values = fn (string $key) => [$rows[$key]['total'], $rows[$key]['inPeriod']];

        $this->assertSame([6, 3], $values('submissionsReceived'));
        $this->assertSame([1, 0], $values('submissionsAccepted'));
        $this->assertSame([2, 1], $values('submissionsDeclined'));
        $this->assertSame([1, 0], $values('submissionsDeclinedDeskReject'));
        $this->assertSame([2, 1], $values('submissionsInProgress'));
        $this->assertSame([1, 1], $values('submissionsImported'));
        $this->assertSame([3, 2], $values('submissionsSkipped'));
        $this->assertSame([4, 1], $values('daysToDecision'));
        $this->assertSame([10, null], $values('daysToAccept'));
        $this->assertEquals([0.17, 0], $values('acceptanceRate'));
        $this->assertEquals([0.33, 1], $values('declineRate'));
        $this->assertSame(2, $rows['submissionsReceived']['averagePerYear']);
        $this->assertNull($rows['submissionsAccepted']['averagePerYear']);

        // The sections do not change what is being worked on.
        $sectionId = Section::factory()->for($this->journal)->create()->id;
        $this->getJson("$this->url/editorial?sectionIds[]=$sectionId")->assertJsonPath('data.rows.0.total', 0)->assertJsonPath('data.activeByStage.0.count', 2);

        $this->getJson("$this->url/editorial")->assertJsonPath('data.rows.0.inPeriod', null)->assertJsonPath('meta.startDate', null);
        $this->assertStringContainsString("Trends,\"All dates\",Total\n\"Submissions Received\",,6", $this->get("$this->url/editorial", ['Accept' => 'text/csv'])->streamedContent());
    }

    public function test_only_the_last_decision_to_decline_counts(): void
    {
        $this->submit('2026-01-01', SubmissionStatus::Declined, [
            [DecisionType::InitialDecline, '2026-01-02'], [DecisionType::RevertInitialDecline, '2026-01-03'],
            [DecisionType::SendToReview, '2026-01-04'], [DecisionType::Decline, '2026-02-05'],
        ]);

        $rows = array_column($this->getJson("$this->url/editorial?startDate=2026-01-01&endDate=2026-01-31")->json('data.rows'), null, 'key');
        $counts = array_map(fn (string $key) => [$rows[$key]['total'], $rows[$key]['inPeriod']], ['submissionsDeclined', 'submissionsDeclinedDeskReject', 'submissionsDeclinedPostReview']);

        $this->assertSame([[1, 0], [0, 0], [1, 0]], $counts);
    }

    public function test_editors_get_a_report_every_month(): void
    {
        Mail::fake();
        $editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        $this->userWithRole(Role::Author, $this->journal);
        $this->submit('2026-02-28 23:00', SubmissionStatus::Queued);
        $this->submit('2026-03-01 00:00', SubmissionStatus::Queued);

        SendStatisticsReport::dispatchSync($this->journal, '2026-02');

        Mail::assertQueued(StatisticsReport::class, 2);
        Mail::assertQueued(StatisticsReport::class, fn (StatisticsReport $mail) => $mail->hasTo($editor->email)
            && $mail->newSubmissions() === '1' && $mail->totalSubmissions() === '2' && $this->isWholeReport($mail->rawAttachments[0]['data']));

        $this->journal->forceFill(['editorial_stats_email' => false])->save();
        SendStatisticsReport::dispatchSync($this->journal, '2026-02');
        Mail::assertQueued(StatisticsReport::class, 2);
    }

    private function isWholeReport(string $table): bool
    {
        foreach (["\xEF\xBB\xBF\"Active Submissions\",Total\nSubmission,2\n", "\n\nTrends,\"February, 2026\",Total\n\"Submissions Received\",1,2\n", "\n\nUsers,Total\n\"All Users\",3\n\"Journal Manager\",1\n\"Section Editor\",1\n"] as $block) {
            $this->assertStringContainsString($block, $table);
        }

        return true;
    }

    public function test_people(): void
    {
        $this->giveRole($user = $this->userWithRole(Role::Author, $this->journal), Role::Reviewer, $this->journal);
        $user->forceFill(['date_registered' => '2026-01-15 10:00'])->save();
        $this->userWithRole(Role::Author, Journal::factory()->create());
        UserGroup::factory()->for($this->journal)->create(['role_id' => Role::Reader]);

        $roles = array_column($this->getJson("$this->url/users")->assertOk()->assertJsonPath('data.total', 2)->json('data.roles'), 'count', 'role');
        $this->assertSame([1, 1, 1, 0], [$roles['manager'], $roles['author'], $roles['reviewer'], $roles['reader']]);
        $this->assertArrayNotHasKey('siteAdmin', $roles);
        // There is no group for it.
        $this->assertArrayNotHasKey('assistant', $roles);
        $this->getJson("$this->url/users?registeredFrom=2026-01-15&registeredUntil=2026-01-15")->assertJsonPath('data.total', 1);
        $this->getJson("$this->url/users?isDisabled=1")->assertJsonPath('data.total', 0);
    }

    public function test_what_counter_reports_can_be_about(): void
    {
        $this->getJson("$this->url/counter")->assertOk()->assertJsonPath('data.startDate', null);
        $this->publish('First')->currentPublication->forceFill(['date_published' => '2026-01-20'])->save();
        $institution = Institution::factory()->for($this->journal)->create(['name' => ['en' => 'Library']]);
        Institution::factory()->create();

        $this->getJson("$this->url/counter")->assertJson(['data' => [
            'startDate' => '2026-02-01', 'endDate' => '2026-02-28',
            'institutions' => [['id' => $institution->id, 'name' => 'Library']],
        ]])->assertJsonCount(1, 'data.institutions')->assertJsonPath('data.reports.2.filters.access_type', ['OA_Gold', 'Controlled']);
    }

    public function test_who_can_see_statistics(): void
    {
        $paths = ['publications', 'publications/timeline', 'publications/files', 'publications/countries', 'issues', 'issues/timeline', 'context/timeline', 'editorial', 'users'];

        foreach ([[Role::SectionEditor, 200], [Role::Assistant, 403], [Role::Author, 403], [Role::Reviewer, 403]] as [$role, $status]) {
            Sanctum::actingAs($this->userWithRole($role, $this->journal));

            foreach ($paths as $path) {
                $this->getJson("$this->url/$path")->assertStatus($status);
            }
        }

        Sanctum::actingAs($this->userWithRole(Role::Manager, Journal::factory()->create()));
        $this->getJson("$this->url/editorial")->assertForbidden();
        $this->getJson('/api/v2/site/statistics')->assertForbidden();
    }

    public function test_the_list_needs_the_same_number_of_queries_for_many(): void
    {
        $count = fn () => count($this->queriesOf(fn () => $this->getJson("$this->url/publications")->assertOk()));
        $this->read($this->publish('A'), UsageType::Abstract, 1, '2026-02-01');
        $count();
        $few = $count();
        $this->read($this->publish('B'), UsageType::Abstract, 1, '2026-02-01');
        $this->read($this->publish('C'), UsageType::Abstract, 1, '2026-02-01');

        $this->assertSame($few, $count());
    }

    private function publish(string $title): Submission
    {
        $submission = Submission::factory()->for($this->journal)->create(['status' => SubmissionStatus::Published]);
        $submission->currentPublication->update([
            'title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => '2026-01-01',
            'section_id' => Section::factory()->for($this->journal)->create()->id,
        ]);

        return $submission;
    }

    /** @param array<string, mixed> $attributes */
    private function read(Submission $submission, UsageType $type, int $times, string $day, ?UsageFileType $fileType = null, array $attributes = []): void
    {
        SubmissionMetric::factory()->for($submission)->create(['assoc_type' => $type, 'metric' => $times, 'date' => $day, 'file_type' => $fileType, ...$attributes]);
    }

    /** @param list<array{DecisionType, string}> $decisions */
    private function submit(string $date, SubmissionStatus $status, array $decisions = [], WorkflowStage $stage = WorkflowStage::Submission): Submission
    {
        $submission = Submission::factory()->for($this->journal)->create(['date_submitted' => $date, 'status' => $status, 'stage_id' => $stage]);

        foreach ($decisions as [$type, $decided]) {
            Decision::factory()->for($submission)->create(['decision' => $type, 'date_decided' => $decided]);
        }

        return $submission;
    }
}

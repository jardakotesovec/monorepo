<?php

namespace Tests\Feature\Workflow;

use App\Models\Issue;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Submissions\SendEditorialReminders;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Tests\ReadsSentMail;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class EditorialSubmissionApiTest extends TestCase
{
    use ReadsSentMail, RefreshDatabase;

    private Journal $journal;

    private User $manager;

    private User $editor;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        $this->url = "/api/v2/journals/{$this->journal->path}";
        Sanctum::actingAs($this->manager);
    }

    public function test_every_view_has_its_submissions_and_their_number(): void
    {
        $new = $this->submission(WorkflowStage::Submission);
        $handled = $this->submission(WorkflowStage::Submission);
        $this->assign($this->editor, $handled, Role::SectionEditor);
        $draft = Submission::factory()->draft()->create(['context_id' => $this->journal->id]);
        $empty = $this->inReview();
        $waiting = $this->inReview([['date_due' => now()->addWeek()]]);
        $late = $this->inReview([['date_due' => now()->subDays(2)]]);
        $received = $this->inReview([['date_completed' => now()]]);
        $confirmed = $this->inReview([['date_completed' => now(), 'considered' => ReviewConsideration::Considered, 'date_considered' => now()]]);
        $revised = $this->inReview([], ReviewRoundStatus::RevisionsSubmitted);
        $copyediting = $this->submission(WorkflowStage::Copyediting);
        $production = $this->submission(WorkflowStage::Production);
        $scheduled = $this->submission(WorkflowStage::Production, SubmissionStatus::Scheduled);
        $published = $this->submission(WorkflowStage::Done, SubmissionStatus::Published);
        $declined = $this->submission(WorkflowStage::Review, SubmissionStatus::Declined);
        $this->submission(WorkflowStage::Submission, journal: Journal::factory()->create());
        $review = [$empty, $waiting, $late, $received, $confirmed, $revised];

        $expected = [
            'assigned' => [],
            'active' => [$new, $handled, $draft, ...$review, $copyediting, $production],
            'needsEditor' => [$new, ...$review, $copyediting, $production],
            'submission' => [$new, $handled, $draft],
            'needsReviews' => [$empty, $waiting, $late, $received, $revised],
            'awaitingReviews' => [$waiting, $late],
            'reviewsSubmitted' => [$received, $confirmed],
            'reviewsOverdue' => [$late],
            'revisionsSubmitted' => [$revised],
            'review' => $review,
            'copyediting' => [$copyediting],
            'production' => [$production],
            'scheduled' => [$scheduled],
            'published' => [$published],
            'declined' => [$declined],
        ];

        $views = $this->getJson("$this->url/submissionViews")->assertOk()->json('data');
        $this->assertSame(array_map(count(...), $expected), array_column($views, 'count', 'view'));

        foreach ($expected as $view => $submissions) {
            $ids = array_map(fn (Submission $submission) => $submission->id, $submissions);
            $this->assertEqualsCanonicalizing($ids, $this->ids("view=$view"), $view);
        }
        $this->assertCount(14, $this->ids());
    }

    public function test_only_the_last_round_counts(): void
    {
        $submission = $this->inReview([['date_due' => now()->subDays(2)], ['date_completed' => now()]]);
        ReviewRound::factory()->create(['submission_id' => $submission->id, 'round' => 2, 'status' => ReviewRoundStatus::PendingReviewers]);

        $this->assertSame([], $this->ids('view=reviewsOverdue'));
        $this->assertSame([], $this->ids('view=reviewsSubmitted'));
        $this->getJson("$this->url/submissions?view=needsReviews")->assertJsonPath('data.0.reviews.active', 0)->assertJsonPath('data.0.reviewRound.round', 2);
    }

    public function test_the_journal_says_how_many_reviews_are_needed(): void
    {
        $confirmed = ['date_completed' => now(), 'considered' => ReviewConsideration::Considered, 'date_considered' => now()];
        $one = $this->inReview([$confirmed]);
        $two = $this->inReview([$confirmed, $confirmed]);
        $this->assertSame([], $this->ids('view=needsReviews'));

        $this->journal->update(['num_reviews_per_submission' => 2]);
        $this->assertSame([$one->id], $this->ids('view=needsReviews'));
        $this->assertSame([$two->id => ['enoughReviews'], $one->id => []], $this->notices('view=review'));
    }

    public function test_editors_see_only_what_they_are_assigned_to(): void
    {
        $mine = $this->submission(WorkflowStage::Submission);
        $this->submission(WorkflowStage::Submission);
        $written = $this->submission(WorkflowStage::Submission);
        $this->assign($this->editor, $mine, Role::SectionEditor);
        $this->assign($this->editor, $written, Role::Author);
        Sanctum::actingAs($this->editor);

        $this->assertSame([$mine->id], $this->ids());
        $this->assertSame([$mine->id], $this->ids('view=active'));
        $views = array_column($this->getJson("$this->url/submissionViews")->assertOk()->assertJsonMissing(['editorIds'])->json('data'), 'count', 'view');
        $this->assertSame([1, 1], [$views['active'], $views['assigned']]);
        $this->assertArrayNotHasKey('needsEditor', $views);
        $this->assertSame(0, $views['declined']);
        $this->getJson("$this->url/submissions?view=needsEditor")->assertUnprocessable();
        $this->getJson("$this->url/submissions?editorIds[]=$this->editor->id")->assertUnprocessable();

        // What was declined does not vanish for them.
        $mine->update(['status' => SubmissionStatus::Declined]);
        $this->submission(WorkflowStage::Submission, SubmissionStatus::Declined);
        $this->assertSame([$mine->id], $this->ids('view=declined'));

        // Without the role the assignment is worth nothing.
        $this->editor->memberships()->update(['date_end' => now()->subDay()]);
        $this->giveRole($this->editor, Role::Assistant, $this->journal);
        $this->assertSame([], $this->ids());
    }

    public function test_authors_reviewers_and_others_have_no_editorial_lists(): void
    {
        foreach ([Role::Author, Role::Reviewer, Role::Reader] as $role) {
            Sanctum::actingAs($this->userWithRole($role, $this->journal));
            $this->getJson("$this->url/submissions")->assertForbidden();
            $this->getJson("$this->url/submissionViews")->assertForbidden();
        }
        Sanctum::actingAs($this->userWithRole(Role::Manager, Journal::factory()->create()));
        $this->getJson("$this->url/submissions")->assertForbidden();
    }

    public function test_filters(): void
    {
        $section = Section::factory()->create(['journal_id' => $this->journal->id]);
        $issue = Issue::factory()->create(['journal_id' => $this->journal->id]);
        $category = Category::factory()->create(['context_id' => $this->journal->id]);
        [$inSection, $inIssue, $inCategory, $edited, $quiet] = array_map(fn () => $this->submission(WorkflowStage::Submission), range(1, 5));
        $inSection->currentPublication->update(['section_id' => $section->id]);
        $inIssue->currentPublication->update(['issue_id' => $issue->id]);
        $inCategory->currentPublication->categories()->attach($category);
        $this->assign($this->editor, $edited, Role::SectionEditor);
        $quiet->update(['date_last_activity' => now()->subDays(40)]);

        $this->assertSame([$inSection->id], $this->ids("sectionIds[]=$section->id"));
        $this->assertSame([$inIssue->id], $this->ids("issueIds[]=$issue->id"));
        $this->assertSame([$inCategory->id], $this->ids("categoryIds[]=$category->id"));
        $this->assertSame([$edited->id], $this->ids("editorIds[]={$this->editor->id}"));
        $this->assertSame([$quiet->id], $this->ids('daysInactive=30'));
        $this->assertSame([], $this->ids("daysInactive=30&sectionIds[]=$section->id"));

        $foreign = Section::factory()->create();
        $this->getJson("$this->url/submissions?sectionIds[]=$foreign->id&view=nothing&sort=title&daysInactive=0")
            ->assertUnprocessable()->assertJsonValidationErrors(['sectionIds.0', 'view', 'sort', 'daysInactive']);
    }

    public function test_the_choices_for_the_filters(): void
    {
        $parent = Category::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Sea']]);
        $child = Category::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Moss'], 'parent_id' => $parent->id]);
        Category::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Peat'], 'parent_id' => $child->id]);
        Section::factory()->create(['journal_id' => $this->journal->id, 'title' => ['en' => 'Old'], 'is_inactive' => true]);
        Issue::factory()->create(['journal_id' => $this->journal->id, 'published' => false]);

        Sanctum::actingAs($this->manager);
        $choices = $this->getJson("$this->url/submissionFilters")->assertOk()->json('data');
        $this->assertSame(['Sea', 'Sea > Moss', 'Sea > Moss > Peat'], array_column($choices['categories'], 'label'));
        $this->assertSame([null, $parent->id, $child->id], array_column($choices['categories'], 'parentId'));
        $this->assertSame(['en' => 'Peat'], $choices['categories'][2]['title']);
        $this->assertContains('Old', array_column($choices['sections'], 'label'));
        $this->assertCount(1, $choices['issues']);
        $this->assertContains($this->editor->id, array_column($choices['editors'], 'id'));

        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->assertSame([], $this->getJson("$this->url/submissionFilters")->assertOk()->assertJsonMissingPath('data.editors')->json('data.issues'));
    }

    public function test_search(): void
    {
        $one = $this->submission(WorkflowStage::Submission, title: 'The Moths of Moravia', author: 'Dvořáková');
        $two = $this->submission(WorkflowStage::Submission, title: 'Butterflies', author: 'Novak');
        $two->currentPublication->update(['doi_id' => Doi::factory()->create(['context_id' => $this->journal->id, 'doi' => '10.1234/abc.2'])->id]);

        $this->assertSame([$one->id], $this->ids('search='.urlencode('moths dvořáková')));
        $this->assertSame([], $this->ids('search='.urlencode('moths novak')));
        $this->assertSame([$two->id], $this->ids("search=$two->id"));
        $this->assertSame([$two->id], $this->ids('search='.urlencode('https://doi.org/10.1234/ABC')));
        $this->assertSame([], $this->ids('search=%25'));
    }

    public function test_a_manager_who_reviews_does_not_find_out_who_wrote_it(): void
    {
        $submission = $this->inReview([], title: 'Moths', author: 'Secretson');
        $this->giveRole($this->manager, Role::Reviewer, $this->journal);
        ReviewAssignment::factory()->create(['submission_id' => $submission->id, 'review_round_id' => $submission->reviewRounds()->sole()->id, 'reviewer_id' => $this->manager->id, 'review_method' => ReviewMethod::DoubleAnonymous]);

        $response = $this->getJson("$this->url/submissions?search=moths")->assertOk()
            ->assertJsonPath('data.0.authorsShort', null)
            ->assertJsonPath('data.0.reviews', null)
            ->assertJsonPath('data.0.notices.0.code', 'ownReview');
        $this->assertStringNotContainsString('Secretson', $response->content());
        $this->assertSame([], $this->ids('search=secretson'));
    }

    public function test_a_manager_who_is_the_author_does_not_learn_who_reviews(): void
    {
        $submission = $this->inReview([['date_due' => now()->subDays(3), 'reviewer_id' => User::factory()->create(['family_name' => ['en' => 'Hiddenberg']])->id]]);
        $this->assign($this->manager, $submission, Role::Author);

        $response = $this->getJson("$this->url/submissions")->assertOk()->assertJsonPath('data.0.reviews', null)->assertJsonPath('data.0.notices.0.code', 'ownSubmission');
        $this->assertStringNotContainsString('Hiddenberg', $response->content());
    }

    public function test_an_assistant_without_access_to_the_review_does_not_get_the_round(): void
    {
        $submission = $this->inReview([[]]);
        $this->assign($copyeditor = User::factory()->create(), $submission, Role::Assistant, stages: [WorkflowStage::Copyediting]);

        $stages = $this->actingAs($copyeditor)->getJson("$this->url/submissions/$submission->id")->assertOk()
            ->assertJsonPath('data.stage', 'review')->assertJsonPath('data.reviewRound', null)->assertJsonPath('data.can.viewWorkflow', true)
            ->json('data.stages');
        $this->assertSame(['view' => false, 'viewWorkflow' => false], array_column($stages, 'can', 'stage')['review']);
    }

    public function test_a_row_tells_what_the_columns_need(): void
    {
        $submission = $this->inReview([['date_due' => now()->subDays(2)], ['date_completed' => now()], ['declined' => true]], title: 'Moths', author: 'Novak');
        $submission->update(['date_submitted' => now()->subDays(30), 'date_last_activity' => now()->subDays(4)]);
        Decision::factory()->create(['submission_id' => $submission->id, 'stage_id' => WorkflowStage::Submission, 'decision' => DecisionType::SendToReview, 'date_decided' => now()->subDays(10)]);
        Decision::factory()->create(['submission_id' => $submission->id, 'stage_id' => WorkflowStage::Review, 'decision' => DecisionType::RequestRevisions, 'date_decided' => now()->subDays(5)]);
        $this->assign($this->editor, $submission, Role::SectionEditor, ['recommend_only' => true]);

        $this->getJson("$this->url/submissions")->assertOk()
            ->assertJsonPath('data.0.id', $submission->id)
            ->assertJsonPath('data.0.authorsShort', $submission->currentPublication->refresh()->authorsShort())
            ->assertJsonPath('data.0.stage', 'review')
            ->assertJsonPath('data.0.daysInStage', 10)
            ->assertJsonPath('data.0.daysInactive', 4)
            ->assertJsonPath('data.0.editors', [['id' => $this->editor->id, 'name' => $this->editor->name(), 'recommendOnly' => true]])
            ->assertJsonPath('data.0.reviewRound.status', 'reviewsOverdue')
            ->assertJsonPath('data.0.reviews.active', 2)
            ->assertJsonPath('data.0.reviews.submitted', 1)
            ->assertJsonPath('data.0.reviews.confirmed', 0)
            ->assertJsonPath('data.0.reviews.assignments.*.status', ['reviewOverdue', 'received', 'declined'])
            ->assertJsonPath('data.0.can.viewWorkflow', true)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_the_next_step_depends_on_the_reader(): void
    {
        $new = $this->submission(WorkflowStage::Submission);
        $draft = Submission::factory()->draft()->create(['context_id' => $this->journal->id]);
        $empty = $this->inReview();
        $revised = $this->inReview([], ReviewRoundStatus::ResubmissionSubmitted);
        Decision::factory()->inReview($round = $revised->reviewRounds()->sole(), DecisionType::RequestResubmission)->create(['date_decided' => now()->subDay()]);
        $round->files()->attach(SubmissionFile::factory()->create(['submission_id' => $revised->id, 'file_stage' => FileStage::ReviewRevision]), ['submission_id' => $revised->id, 'stage_id' => WorkflowStage::Review]);
        $revision = $this->inReview([], ReviewRoundStatus::RevisionsRequested);
        $copyediting = $this->submission(WorkflowStage::Copyediting);
        $scheduled = $this->submission(WorkflowStage::Production, SubmissionStatus::Scheduled);
        $scheduled->currentPublication->update(['issue_id' => Issue::factory()->create(['journal_id' => $this->journal->id])->id]);
        $declined = $this->submission(WorkflowStage::Submission, SubmissionStatus::Declined);

        $this->assertEquals([
            $new->id => ['assignEditor'],
            $draft->id => ['incomplete'],
            $empty->id => ['assignReviewers'],
            $revised->id => ['revisionsSubmitted', 'newReviewRound'],
            $revision->id => ['revisionsRequested'],
            $copyediting->id => ['copyeditedFiles'],
            $scheduled->id => ['scheduled'],
            $declined->id => ['declined'],
        ], $this->notices());

        // One editor recommends, the other waits for it.
        $second = $this->userWithRole(Role::SectionEditor, $this->journal);
        $this->assign($this->editor, $empty, Role::SectionEditor, ['recommend_only' => true]);
        $this->assign($second, $empty, Role::SectionEditor);
        Sanctum::actingAs($second);
        $this->assertSame([$empty->id => ['pendingRecommendations']], $this->notices());
        Sanctum::actingAs($this->editor);
        $this->assertSame([$empty->id => ['assignReviewers']], $this->notices());

        Decision::factory()->inReview($empty->reviewRounds()->sole(), DecisionType::RecommendAccept)->create(['editor_id' => $this->editor->id]);
        $this->assertSame([$empty->id => ['recommendationMade']], $this->notices());
        Sanctum::actingAs($second);
        $this->assertSame([$empty->id => ['recommendationsCompleted']], $this->notices());
    }

    public function test_managers_leave_the_reviews_to_recommending_editors_once_somebody_reviews(): void
    {
        $submission = $this->inReview();
        $this->assign($this->editor, $submission, Role::SectionEditor, ['recommend_only' => true]);
        $this->assertSame([$submission->id => ['assignReviewers']], $this->notices());

        ReviewAssignment::factory()->create(['submission_id' => $submission->id, 'review_round_id' => $submission->reviewRounds()->sole()->id, 'round' => 1]);
        $this->assertSame([$submission->id => ['pendingRecommendations']], $this->notices());
    }

    public function test_order_and_pages(): void
    {
        [$a, $b, $c] = [
            $this->submission(WorkflowStage::Submission), $this->submission(WorkflowStage::Submission), $this->submission(WorkflowStage::Submission),
        ];
        $a->update(['date_last_activity' => now()->addDay()]);
        $c->update(['date_last_activity' => now()->subDay()]);

        $this->assertSame([$c->id, $b->id, $a->id], $this->ids());
        $this->assertSame([$a->id, $b->id, $c->id], $this->ids('sort=id'));
        $this->assertSame([$a->id, $b->id, $c->id], $this->ids('sort=-lastActivityAt'));
        $this->assertSame([$c->id, $b->id, $a->id], $this->ids('sort=lastActivityAt'));
        $this->assertSame([$a->id], $this->ids('perPage=2&page=2'));
    }

    public function test_the_number_of_queries_is_constant(): void
    {
        $count = function (string $path, int $more) {
            foreach (range(1, $more) as $i) {
                $submission = $this->inReview([['date_due' => now()->subDay()], ['date_completed' => now()]]);
                $this->assign($this->editor, $submission, Role::SectionEditor, ['recommend_only' => true]);
                $this->inReview([], ReviewRoundStatus::RevisionsRequested);
            }
            app(AccessResolver::class)->forget();

            return count($this->queriesOf(fn () => $this->getJson("$this->url/$path")->assertOk()));
        };

        $count('submissions', 1);
        $this->assertSame($count('submissions', 1), $count('submissions', 3));
        $count('submissionViews', 1);
        $this->assertLessThan(12, $count('submissionViews', 1));
    }

    public function test_drafts_can_be_thrown_away_together(): void
    {
        $drafts = Submission::factory()->draft()->count(2)->create(['context_id' => $this->journal->id]);
        $submitted = $this->submission(WorkflowStage::Submission);
        $foreign = Submission::factory()->draft()->create();
        $author = $this->userWithRole(Role::Reader, $this->journal);
        $this->assign($author, $drafts[0], Role::Author);

        Sanctum::actingAs($author);
        $this->deleteJson("$this->url/submissions", ['ids' => $drafts->modelKeys()])->assertUnprocessable()->assertJsonValidationErrors('ids.1')->assertJsonMissingValidationErrors('ids.0');
        $this->assertSame(4, Submission::count());
        $this->deleteJson("$this->url/submissions", ['ids' => [$drafts[0]->id]])->assertNoContent();

        Sanctum::actingAs($this->manager);
        $this->deleteJson("$this->url/submissions", ['ids' => [$submitted->id, $foreign->id]])->assertUnprocessable()->assertJsonValidationErrors(['ids.0', 'ids.1']);
        $this->deleteJson("$this->url/submissions", [])->assertUnprocessable();
        $this->deleteJson("$this->url/submissions", ['ids' => [$drafts[1]->id]])->assertNoContent();
        $this->assertSame(2, Submission::count());
    }

    public function test_editors_are_reminded_of_what_waits_for_them(): void
    {
        $this->journal->update(['enabled' => true]);
        $new = $this->submission(WorkflowStage::Submission, title: 'Moths');
        $requested = $this->inReview([], ReviewRoundStatus::RevisionsRequested, title: 'Waiting for the authors');
        $quiet = $this->submission(WorkflowStage::Copyediting, title: 'Forgotten');
        $quiet->update(['date_last_activity' => now()->subDays(40)]);
        $busy = $this->submission(WorkflowStage::Copyediting, title: 'In hand');
        foreach ([$new, $requested, $quiet, $busy] as $submission) {
            $this->assign($this->editor, $submission, Role::SectionEditor);
        }

        app(SendEditorialReminders::class)->handle();

        $email = $this->sentMail()->sole();
        $this->assertSame($this->editor->email, $email->getTo()[0]->getAddress());
        $body = (string) $email->getHtmlBody();
        $this->assertStringContainsString('Moths', $body);
        $this->assertStringContainsString('Inactive for more than 30 days in the Copyediting stage.', $body);
        $this->assertStringNotContainsString('In hand', $body);
        $this->assertStringNotContainsString('Waiting for the authors', $body);
    }

    /** @param list<array<string, mixed>> $reviews */
    private function inReview(array $reviews = [], ?ReviewRoundStatus $status = null, string $title = 'Title', ?string $author = null): Submission
    {
        $submission = $this->submission(WorkflowStage::Review, title: $title, author: $author);
        $round = ReviewRound::factory()->create(['submission_id' => $submission->id, 'round' => 1, 'status' => $status ?? ReviewRoundStatus::PendingReviewers]);
        foreach ($reviews as $review) {
            ReviewAssignment::factory()->create(['submission_id' => $submission->id, 'review_round_id' => $round->id, 'round' => 1, 'date_confirmed' => now(), ...$review]);
        }

        return $submission;
    }

    private function submission(WorkflowStage $stage, SubmissionStatus $status = SubmissionStatus::Queued, ?Journal $journal = null, string $title = 'Title', ?string $author = null): Submission
    {
        $submission = Submission::factory()->create(['context_id' => $journal->id ?? $this->journal->id, 'stage_id' => $stage, 'status' => $status]);
        $submission->currentPublication->update(['title' => ['en' => $title]]);

        if ($author !== null) {
            Contributor::factory()->create(['publication_id' => $submission->current_publication_id, 'family_name' => ['en' => $author]]);
        }

        return $submission;
    }

    /** @return list<int> */
    private function ids(string $query = ''): array
    {
        app(AccessResolver::class)->forget();

        return $this->getJson("$this->url/submissions?$query")->assertOk()->json('data.*.id');
    }

    /** @return array<int, list<string>> */
    private function notices(string $query = ''): array
    {
        app(AccessResolver::class)->forget();
        $rows = $this->getJson("$this->url/submissions?$query")->assertOk()->json('data');

        return array_map(fn (array $row) => array_column($row['notices'], 'code'), array_column($rows, null, 'id'));
    }
}

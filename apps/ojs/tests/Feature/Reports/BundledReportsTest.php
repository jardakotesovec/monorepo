<?php

namespace Tests\Feature\Reports;

use App\Enums\SubscriptionStatus;
use App\Models\InstitutionalSubscription;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Pkp\Core\Decisions\Decisions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewFormResponse;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

final class BundledReportsTest extends ReportTestCase
{
    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-03-10 12:00');
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
    }

    public function test_articles_with_authors_and_editors(): void
    {
        $first = $this->article([
            'title' => ['en' => 'Salt &amp; <i>Water</i>'], 'subtitle' => ['en' => 'A Study'], 'abstract' => ['en' => '<p>One.</p><p>Two &lt; three.</p>'],
            'keywords' => ['en' => ['Salt', 'Water']], 'supporting_agencies' => ['en' => ['Science Fund']], 'date_published' => '2026-02-20',
        ])->submission;
        $first->update(['date_submitted' => '2026-01-05 10:00:00', 'status' => SubmissionStatus::Published]);
        Contributor::factory()->for($first->currentPublication)->create(['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva'], 'email' => 'ana@example.org', 'biography' => ['en' => '<p>Writes.</p>'], 'country' => 'PT']);
        Contributor::factory()->for($first->currentPublication)->organization()->create(['organization_name' => ['en' => 'Sea Group']]);

        $second = Submission::factory()->for($this->journal)->create(['date_submitted' => '2026-02-05', 'stage_id' => WorkflowStage::Review]);

        $editor = User::factory()->create(['given_name' => ['en' => 'Edda'], 'family_name' => ['en' => 'Moll'], 'email' => 'edda@example.org']);
        $this->assign($editor, $first, Role::SectionEditor);
        $this->decide($first, $editor, DecisionType::SkipReview, '2026-01-06 09:00:00');
        $this->decide($first, $editor, DecisionType::SendToProduction, '2026-01-07 09:00:00');
        // Was never assigned, or is not any more.
        $this->decide($first, User::factory()->create(['given_name' => ['en' => 'Gone']]), DecisionType::NewReviewRound, '2026-01-08 09:00:00');

        [$salt, $draft] = $this->table('articles', $this->manager);

        $this->assertSame('Salt & Water: A Study', $salt['Title']);
        $this->assertSame("One.\nTwo < three.", $salt['Abstract']);
        $this->assertSame(['Ana', 'Silva', 'PT', 'ana@example.org', 'Writes.'], [
            $salt['Given Name (Author 1)'], $salt['Family Name (Author 1)'], $salt['Country (Author 1)'], $salt['Email address (Author 1)'] ?? $salt['Email (Author 1)'],
            $salt['Bio Statement (e.g., department and rank) (Author 1)'],
        ]);
        $this->assertSame('Sea Group', $salt['Given Name (Author 2)']);
        $this->assertSame(['Salt, Water', 'Science Fund', 'Published'], [$salt['Keywords'], $salt['Supporting Agencies'], $salt['Status']]);
        $this->assertSame(['2026-01-05 10:00:00', '2026-02-20'], [$salt['Date submitted'], $salt['First published']]);
        $this->assertStringEndsWith("/dashboard/editorial?workflowSubmissionId=$first->id", $salt['URL']);
        $this->assertSame(['Edda', 'Moll'], [$salt['Given Name (Editor 1)'], $salt['Family Name (Editor 1)']]);
        $this->assertSame(app(Decisions::class)->rulesOf(DecisionType::SkipReview)->label($first), $salt['Editor Decision 1  (Editor 1)']);
        $this->assertSame('2026-01-07 09:00:00', $salt['Date decided 2  (Editor 1)']);
        $this->assertSame(['Gone', app(Decisions::class)->rulesOf(DecisionType::NewReviewRound)->label($first), ''], [$salt['Given Name (Editor 2)'], $salt['Editor Decision 1  (Editor 2)'], $salt['Editor Decision 2  (Editor 2)']]);

        $this->assertSame([(string) $second->id, 'Review', '', ''], [$draft['Submission ID'], $draft['Status'], $draft['Given Name (Author 1)'], $draft['Given Name (Editor 1)']]);

        $this->assertSame([(string) $second->id], array_column($this->table('articles', $this->manager, '?startDate=2026-01-06'), 'Submission ID'));
        $this->assertSame([(string) $first->id], array_column($this->table('articles', $this->manager, '?endDate=2026-01-05'), 'Submission ID'));
        // Without a submission there are no columns for authors and editors.
        $this->assertCount(1, $lines = $this->report('articles', $this->manager, '?startDate=2026-03-01'));
        $this->assertCount(19, $lines[0]);
    }

    public function test_nobody_learns_more_than_in_the_workflow(): void
    {
        $mine = $this->article(['title' => ['en' => 'Mine']])->submission;
        $other = $this->article(['title' => ['en' => 'Other']])->submission;
        array_map(fn (Submission $submission) => $this->review($submission), [$mine, $other]);
        Contributor::factory()->for($other->currentPublication)->create(['family_name' => ['en' => 'Quillfeather']]);

        $editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        $this->assertSame([], $this->table('articles', $editor));
        $this->assertSame([], $this->table('reviews', $editor));
        $this->assign($editor, $mine, Role::SectionEditor);
        $this->assertSame(['Mine'], array_column($this->table('articles', $editor), 'Title'));
        $this->assertSame(['Mine'], array_column($this->table('reviews', $editor), 'Submission Title'));

        // An editor who wrote one of them does not learn who reviews it.
        $this->assign($this->manager, $mine, Role::Author);
        $this->assertSame(['Other'], array_column($this->table('reviews', $this->manager), 'Submission Title'));
        $this->assertCount(2, $this->table('articles', $this->manager));

        // Who reviews it without knowing the authors does not learn their names.
        $this->assertStringContainsString('Quillfeather', json_encode($this->report('articles', $this->manager)));
        $this->giveRole($this->manager, Role::Reviewer, $this->journal);
        $this->review($other, ['reviewer_id' => $this->manager->id, 'review_method' => ReviewMethod::DoubleAnonymous]);
        $this->assertStringNotContainsString('Quillfeather', json_encode($this->report('articles', $this->manager)));
    }

    public function test_reviews(): void
    {
        $submission = $this->article(['title' => ['en' => 'On salt']])->submission;
        $reviewer = User::factory()->create(['username' => 'rita', 'given_name' => ['en' => 'Rita'], 'interests' => ['Salt', 'Seas'], 'affiliation' => ['en' => 'Sea University']]);
        $recommendation = ReviewerRecommendation::factory()->for($this->journal)->create(['title' => ['en' => 'Print it']]);
        $done = $this->review($submission, [
            'reviewer_id' => $reviewer->id, 'date_assigned' => '2026-02-01', 'date_confirmed' => '2026-02-02', 'date_completed' => '2026-02-03',
            'considered' => ReviewConsideration::Reconsidered, 'reviewer_recommendation_id' => $recommendation->id,
        ]);
        ReviewComment::factory()->create(['submission_id' => $submission->id, 'assoc_id' => $done->id, 'comments' => '<p>Good &amp; short.</p>', 'viewable' => 1]);
        ReviewComment::factory()->create(['submission_id' => $submission->id, 'assoc_id' => $done->id, 'comments' => '<p>For you only.</p>', 'viewable' => 0]);

        $form = ReviewForm::factory()->for($this->journal, 'context')->create();
        $question = ReviewFormElement::factory()->for($form)->create(['question' => ['en' => '<p>Is it new?</p>'], 'element_type' => ReviewFormElementType::RadioButtons, 'possible_responses' => ['en' => ['Yes', 'No']]]);
        $formReview = $this->review($submission, ['reviewer_id' => $reviewer->id, 'round' => 2, 'review_form_id' => $form->id, 'date_assigned' => '2026-02-10', 'date_confirmed' => '2026-02-11', 'date_completed' => '2026-02-12']);
        ReviewFormResponse::factory()->for($question, 'element')->create(['review_id' => $formReview->id, 'response_value' => 1]);

        $this->review($submission, ['date_assigned' => '2026-02-20', 'date_response_due' => '2026-03-07', 'date_due' => '2026-03-20']);
        $this->review($submission, ['date_assigned' => '2026-02-20', 'date_confirmed' => '2026-02-21', 'date_due' => '2026-03-09']);
        $this->review($submission, ['date_assigned' => '2026-02-20', 'date_confirmed' => '2026-02-21', 'date_due' => '2026-03-09', 'cancelled' => true]);

        $table = $this->table('reviews', $this->manager);
        $this->assertCount(5, $table);
        $this->assertSame(['Review', '1', 'On salt', 'rita', 'Rita', 'Sea University', 'Salt, Seas', 'Reconsidered', 'Print it', "Good & short.\n\nFor you only."], [
            $table[0]['Stage'], $table[0]['Round'], $table[0]['Submission Title'], $table[0]['Reviewer'], $table[0]['Given Name'], $table[0]['Affiliation'],
            $table[0]['Reviewing interests'], $table[0]['Consideration'], $table[0]['Recommendation'], $table[0]['Comments On Submission'],
        ]);
        $this->assertSame(['2', "Is it new?\nNo"], [$table[1]['Round'], $table[1]['Comments On Submission']]);
        $this->assertSame([['', ''], ['', ''], ['3', ''], ['', '1'], ['', '']], array_map(fn (array $line) => [$line['Response Overdue Days'], $line['Review Overdue Days']], $table));
        $this->assertSame(['2026-03-07 23:59:59', '2026-03-20 23:59:59'], [$table[2]['Response Due Date'], $table[2]['Review Due Date']]);
        $this->assertSame(['No', 'No', 'No', 'No', 'Yes'], array_column($table, 'Cancelled'));

        $this->assertCount(2, $this->table('reviews', $this->manager, '?endDate=2026-02-10'));
    }

    public function test_users_who_can_sign_in(): void
    {
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $this->userWithRole(Role::Reader, $this->journal)->update(['disabled' => true]);

        $ids = array_column($this->table('users', $this->manager), 'ID');
        $this->assertEqualsCanonicalizing([(string) $this->manager->id, (string) $reader->id], $ids);
    }

    public function test_subscriptions_of_readers_and_institutions(): void
    {
        $reader = User::factory()->create(['given_name' => ['en' => 'Lea'], 'family_name' => ['en' => 'Leser'], 'country' => 'CA', 'phone' => '+1 555', 'mailing_address' => "Road 1\nOttawa"]);
        $yearly = ['name' => ['en' => 'Yearly'], 'cost' => 50, 'currency_code_alpha' => 'CAD', 'duration' => 12];
        $one = Subscription::factory()->for($this->journal)->for($reader, 'user')->for(SubscriptionType::factory()->for($this->journal)->create($yearly), 'type')
            ->create(['status' => SubscriptionStatus::NeedsApproval, 'date_start' => '2026-01-01', 'date_end' => '2026-12-31', 'notes' => '<p>Call.</p>']);
        Subscription::factory()->create();

        $institution = Institution::factory()->for($this->journal)->create(['name' => ['en' => 'Library']]);
        foreach (['10.0.0.1', '10.1.*.*'] as $range) {
            $institution->ipRanges()->save(InstitutionIpRange::fromText($range));
        }
        $two = Subscription::factory()->for($this->journal)->for(User::factory()->create(['country' => null]), 'user')
            ->for(SubscriptionType::factory()->for($this->journal)->create([...$yearly, 'institutional' => true]), 'type')->create();
        InstitutionalSubscription::factory()->for($two)->for($institution)->create(['domain' => 'example.org', 'mailing_address' => 'Hall 2']);

        $lines = $this->report('subscriptions', $this->manager);

        $this->assertCount(7, $lines);
        $this->assertSame(['Individual Subscriptions'], $lines[0]);
        $this->assertSame([(string) $one->id, 'Needs Approval', 'Yearly - 1 year - 50.00 CAD'], array_slice($lines[2], 0, 3));
        $this->assertSame(['2026-01-01', '2026-12-31', '', '', 'Call.', 'Lea Leser', "Road 1\nOttawa", 'Canada', $reader->email, "'+1 555"], array_slice($lines[2], 4));
        $this->assertSame([''], $lines[3]);
        $this->assertSame(['Institutional Subscriptions'], $lines[4]);
        $line = array_combine(array_slice($lines[5], 0, 14), array_slice($lines[6], 0, 14));
        $this->assertSame(['Library', 'Hall 2', 'example.org', "10.0.0.1\n10.1.*.*"], [$line['Institution Name'], $line['Institution Mailing Address'], $line['Domain'], $line['IP Ranges']]);
        $this->assertCount(count($lines[5]), $lines[6]);
    }

    public function test_more_lines_need_no_more_queries(): void
    {
        $count = fn (string $report) => count($this->queriesOf(fn () => $this->report($report, $this->manager)));
        $add = function (): void {
            $submission = $this->article()->submission;
            Contributor::factory()->for($submission->currentPublication)->create();
            $this->assign($editor = User::factory()->create(), $submission, Role::SectionEditor);
            $this->decide($submission, $editor, DecisionType::Accept, '2026-01-06');
            $this->review($submission, ['date_completed' => now(), 'review_form_id' => ReviewForm::factory()->for($this->journal, 'context')->create()->id]);
            Subscription::factory()->for($this->journal)->create();
        };

        $add();
        // The first request also reads what is remembered after it, such as the settings of the plugins.
        $this->report('articles', $this->manager);
        $before = array_map($count, ['articles', 'reviews', 'subscriptions']);
        $add();
        $add();
        $this->assertSame($before, array_map($count, ['articles', 'reviews', 'subscriptions']));
    }

    /** @param array<string, mixed> $attributes */
    private function review(Submission $submission, array $attributes = []): ReviewAssignment
    {
        $round = ReviewRound::query()->where('submission_id', $submission->id)->first() ?? ReviewRound::factory()->for($submission)->create();

        return ReviewAssignment::factory()->for($submission)->for($round)->create(['round' => 1, 'date_response_due' => null, 'date_due' => null, ...$attributes]);
    }

    private function decide(Submission $submission, User $editor, DecisionType $type, string $date): void
    {
        Decision::factory()->for($submission)->create(['editor_id' => $editor->id, 'decision' => $type, 'date_decided' => $date]);
    }
}

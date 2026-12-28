<?php

namespace Tests\Feature\Workflow;

use App\Actions\Decisions\RecordDecision;
use App\Actions\Issues\PublishIssue;
use App\Actions\Issues\RemoveFromIssue;
use App\Actions\Publications\PublishPublication;
use App\Actions\Publications\UpdatePublication;
use App\Actions\Review\AssignReviewer;
use App\Enums\DecisionType;
use App\Enums\IssueAssignment;
use App\Enums\PublicationStatus;
use App\Enums\WorkflowStage;
use App\Models\Issue;
use App\Models\Submission;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** While one request waits for a lock, another one finishes. Here both are in one transaction: a refusal undoes also the other. */
final class ConcurrencyTest extends WorkflowTestCase
{
    public function test_of_two_editors_who_open_a_round_one_succeeds(): void
    {
        $this->submit();
        $this->as($this->manager)->decide(DecisionType::SendToReview)->assertCreated();
        $this->ask($this->reviewer);

        $this->meanwhile('submissions', fn () => app(RecordDecision::class)->handle(Submission::findOrFail($this->submission->id), DecisionType::NewReviewRound, $this->editor));

        // Neither says which round they see.
        $this->postJson($this->to('decisions'), ['decision' => 'newReviewRound'])->assertConflict()->assertJsonPath('code', 'round_is_over');
    }

    public function test_nobody_is_asked_for_a_review_while_the_article_is_accepted(): void
    {
        $this->submit();
        $this->as($this->manager)->decide(DecisionType::SendToReview)->assertCreated();
        $roundId = $this->submission->reviewRounds()->sole()->id;

        $this->meanwhile('submissions', fn () => app(RecordDecision::class)->handle(Submission::findOrFail($this->submission->id), DecisionType::Accept, $this->editor));

        $this->postJson($this->to('reviewAssignments'), ['reviewRoundId' => $roundId, 'reviewerId' => $this->reviewer->id, 'reviewMethod' => 'doubleAnonymous'])
            ->assertConflict()->assertJsonPath('code', 'round_is_over');
        $this->assertDatabaseEmpty('review_assignments');
    }

    public function test_nobody_agrees_to_review_while_the_article_is_accepted(): void
    {
        $this->submit();
        $this->as($this->manager)->decide(DecisionType::SendToReview)->assertCreated();
        $review = $this->ask($this->reviewer);

        $this->meanwhile('submissions', fn () => app(RecordDecision::class)->handle(Submission::findOrFail($this->submission->id), DecisionType::Accept, $this->editor));

        $this->as($this->reviewer)->postJson($this->url("me/reviewAssignments/$review->id/accept"), ['privacyConsent' => true, 'competingInterests' => null])
            ->assertConflict()->assertJsonPath('code', 'review_state');
        $this->assertNull($review->refresh()->date_confirmed);
    }

    public function test_an_article_is_never_left_behind_by_its_issue(): void
    {
        $issue = Issue::factory()->for($this->journal)->create(['published' => false, 'date_published' => null]);
        $publication = $this->submit()->currentPublication;
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $publication->forceFill(['issue_id' => $issue->id, 'issue_assignment' => IssueAssignment::WithIssue])->save();

        // Both ask for the issue first. Otherwise, one of them would not see what the other one does, or they would wait for each other.
        $this->assertSame(['issues', 'submissions'], $this->locksOf(fn () => app(UpdatePublication::class)->handle($publication, ['issue_id' => $issue->id], $this->manager)));

        $this->meanwhile('issues', fn () => app(PublishIssue::class)->handle($issue->fresh(), $this->manager));
        $this->assertSame(['issues', 'submissions'], array_slice($this->locksOf(fn () => app(PublishPublication::class)->handle($publication, $this->manager)), 0, 2));
        $this->assertSame(PublicationStatus::Published, $publication->refresh()->status);
    }

    public function test_what_goes_online_while_it_is_taken_out_of_the_issue_does_not_stay_online(): void
    {
        $issue = Issue::factory()->for($this->journal)->create(['published' => false, 'date_published' => null]);
        $publication = $this->submit()->currentPublication;
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $publication->forceFill(['issue_id' => $issue->id, 'issue_assignment' => IssueAssignment::WithIssue])->save();

        $this->meanwhile('issues', fn () => app(PublishPublication::class)->handle($publication->fresh(), $this->manager));
        app(RemoveFromIssue::class)->handle($publication, $this->manager);

        $this->assertSame(PublicationStatus::Queued, $publication->refresh()->status);
        $this->assertNull($publication->issue_id);
    }

    public function test_two_editors_ask_the_same_reviewer(): void
    {
        $this->submit();
        $this->as($this->manager)->decide(DecisionType::SendToReview)->assertCreated();
        $round = $this->submission->reviewRounds()->sole();

        $this->meanwhile('submissions', fn () => app(AssignReviewer::class)->handle($round->fresh(), $this->reviewer, [], null, $this->editor, null));

        $this->postJson($this->to('reviewAssignments'), ['reviewRoundId' => $round->id, 'reviewerId' => $this->reviewer->id, 'reviewMethod' => 'doubleAnonymous'])
            ->assertConflict()->assertJsonPath('code', 'already_assigned');
    }

    public function test_mysql_shows_what_others_have_done_after_waiting(): void
    {
        foreach (['mysql', 'mariadb'] as $connection) {
            $this->assertSame('READ COMMITTED', config("database.connections.$connection.isolation_level"));
        }

        if (DB::getDriverName() === 'mysql') {
            $this->assertSame('READ-COMMITTED', DB::scalar('select @@transaction_isolation'));
        }
    }

    /** Before the next lock of a row of this table is granted. */
    private function meanwhile(string $table, Closure $other): void
    {
        $isDone = false;

        DB::connection()->beforeExecuting(function (string $query) use ($table, $other, &$isDone) {
            if (! $isDone && $this->lockedTable($query) === $table) {
                $isDone = true;
                $other();
            }
        });
    }

    /** @return list<string> the tables, in the order in which rows of them are locked for the first time */
    private function locksOf(Closure $action): array
    {
        return array_values(array_unique(array_filter(array_map($this->lockedTable(...), $this->queriesOf($action)))));
    }

    private function lockedTable(string $query): ?string
    {
        return str_ends_with($query, 'for update') ? Str::match('/ from [`"](\w+)[`"]/', $query) : null;
    }
}

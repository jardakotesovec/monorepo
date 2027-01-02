<?php

namespace Tests\Feature;

use App\Enums\PressDecision;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\Masthead;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

/** The way of a book through the review in the press and the one outside. */
final class InternalReviewTest extends TestCase
{
    public function test_p3_a_submission_goes_through_both_reviews_to_copyediting(): void
    {
        $colleague = $this->person('Rosalind', 'Quillfeather', 'internalReviewer');
        $expert = $this->person('Dorothea', 'Naysayer', 'externalReviewer');
        $this->as($this->editor)->addFile('submission', 'Manuscript.pdf');
        $this->assertEqualsCanonicalizing(['sendToInternalReview', 'skipInternalReview', 'skipReview', 'initialDecline'], $this->getJson($this->to('possibleDecisions'))->assertOk()->json('data.*.type'));

        $this->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->assertSame(WorkflowStage::InternalReview, $this->submission->stage_id);
        $this->assertSame(['internalReview', 1, 'pendingReviewers'], [$this->round()['stage'], $this->round()['round'], $this->round()['status']]);
        $this->assertCount(1, $this->submission->files()->where('file_stage', FileStage::InternalReviewFile)->get());
        $this->assertStringContainsString('internal', strtolower($this->sentMail('vexley@example.org')->last()->getHtmlBody()));

        $review = $this->ask($colleague);
        $this->review($review);
        $this->as($this->editor)->postJson($this->to("reviewAssignments/$review->id/confirm"))->assertOk();
        $this->decide(PressDecision::RequestRevisionsInternal)->assertCreated();
        $this->assertSame('revisionsRequested', $this->round()['status']);
        $this->as($this->author)->addFile('internalReviewRevision', 'Revised.pdf', ['reviewRoundId' => $this->round()['id']]);
        $this->as($this->editor);
        $this->assertSame('revisionsSubmitted', $this->round()['status']);

        $this->decide(DecisionType::SendToReview)->assertCreated();
        $this->assertSame(WorkflowStage::Review, $this->submission->stage_id);
        $this->assertSame(['review', 1], [$this->round()['stage'], $this->round()['round']]);
        $this->assertSame(['Revised.pdf'], $this->submission->files()->where('file_stage', FileStage::ReviewFile)->get()->map(fn ($file) => (string) $file->name)->all());

        $this->review($this->ask($expert));
        $this->as($this->editor)->decide(DecisionType::Accept)->assertCreated();
        $this->assertSame(WorkflowStage::Copyediting, $this->submission->stage_id);

        // The website thanks those outside, not colleagues.
        $this->assertSame([$expert->id], app(Masthead::class)->reviewers($this->press, now()->year)->pluck('user_id')->all());
    }

    public function test_p3_the_rounds_of_the_two_stages_have_numbers_of_their_own(): void
    {
        $this->as($this->editor);
        $this->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->decide(PressDecision::NewInternalReviewRound)->assertCreated();
        $this->decide(DecisionType::SendToReview)->assertCreated();
        $this->decide(DecisionType::NewReviewRound)->assertCreated();

        $this->assertEquals([[2, 1], [2, 2], [3, 1], [3, 2]], $this->submission->reviewRounds()->orderBy('review_round_id')->get()
            ->map(fn (ReviewRound $round) => [$round->stage_id->value, $round->round])->all());
    }

    public function test_p3_a_cancelled_round_leads_back_to_where_the_book_came_from(): void
    {
        $this->as($this->editor);
        $this->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->decide(PressDecision::NewInternalReviewRound)->assertCreated();
        $this->decide(DecisionType::SendToReview)->assertCreated();

        $this->decide(DecisionType::CancelReviewRound)->assertCreated();
        $this->assertSame(WorkflowStage::InternalReview, $this->submission->stage_id);
        $this->assertSame(2, $this->round()['round']);
        $this->decide(PressDecision::CancelInternalReviewRound)->assertCreated();
        $this->assertSame([WorkflowStage::InternalReview, 1], [$this->submission->stage_id, $this->round()['round']]);
        $this->decide(PressDecision::CancelInternalReviewRound)->assertCreated();
        $this->assertSame(WorkflowStage::Submission, $this->submission->stage_id);
        $this->assertSame(0, $this->submission->reviewRounds()->count());
    }

    public function test_p3_without_an_internal_review_a_round_leads_back_to_the_submission(): void
    {
        $this->as($this->editor)->decide(PressDecision::SkipInternalReview)->assertCreated();
        $this->assertSame(['review', 1], [$this->round()['stage'], $this->round()['round']]);
        $this->decide(DecisionType::CancelReviewRound)->assertCreated();
        $this->assertSame(WorkflowStage::Submission, $this->submission->stage_id);
    }

    public function test_p3_a_book_can_be_declined_in_the_internal_review_and_taken_back(): void
    {
        $this->as($this->editor);
        $this->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->decide(PressDecision::DeclineInternal)->assertCreated();
        $this->assertSame([WorkflowStage::InternalReview, SubmissionStatus::Declined], [$this->submission->stage_id, $this->submission->status]);
        $this->assertSame(['revertDeclineInternal'], $this->getJson($this->to('possibleDecisions'))->json('data.*.type'));
        $this->decide(PressDecision::RevertDeclineInternal)->assertCreated();
        $this->assertSame(SubmissionStatus::Queued, $this->submission->status);
    }

    public function test_p3_an_editor_of_one_review_has_no_rights_in_the_other(): void
    {
        $this->group('sectionEditor')->stages()->where('stage_id', '!=', WorkflowStage::InternalReview)->delete();
        $this->as($this->manager)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $internal = $this->round()['id'];
        $this->as($this->editor)->getJson($this->to("reviewRounds/$internal"))->assertOk();
        $this->getJson($this->to("reviewRounds/$internal/newAssignment?reviewerId={$this->person('Rosalind', 'Quillfeather', 'internalReviewer')->id}"))->assertOk();
        $file = $this->addFile('internalReviewFile', 'For the press.pdf', ['reviewRoundId' => $internal]);

        $this->as($this->manager)->decide(DecisionType::SendToReview)->assertCreated();
        $external = $this->round()['id'];
        $secret = $this->addFile('reviewFile', 'For others.pdf', ['reviewRoundId' => $external]);

        $this->as($this->editor);
        $this->getJson($this->to("files/$file"))->assertOk();
        $this->getJson($this->to("files/$secret"))->assertForbidden();
        $this->getJson($this->to("reviewRounds/$external"))->assertForbidden();
        $this->postJson($this->to('reviewAssignments'), ['reviewRoundId' => $external, 'reviewerId' => $this->manager->id, 'reviewMethod' => 'open'])->assertForbidden();
        $this->postJson($this->to('decisions'), ['decision' => 'accept'])->assertForbidden();
        $this->assertSame([$internal], $this->getJson($this->to('reviewRounds'))->assertOk()->json('data.*.id'));
    }

    public function test_p3_an_editor_can_recommend_the_external_review(): void
    {
        $this->as($this->manager)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->submission->stageAssignments()->where('user_id', $this->editor->id)->update(['recommend_only' => 1]);
        $offered = fn () => $this->as($this->editor)->getJson($this->to('possibleDecisions'))->assertOk()->json('data');
        $this->assertSame(array_fill(0, 5, 'no_deciding_editor'), array_column(array_column($offered(), 'obstacle'), 'code'));

        $this->addParticipant($this->manager, 'manager');
        $this->assertSame(
            ['recommendRevisionsInternal', 'recommendResubmissionInternal', 'recommendAcceptInternal', 'recommendDeclineInternal', 'recommendSendToExternalReview'],
            array_column($offered(), 'type'),
        );
        $possible = $this->getJson($this->to('possibleDecisions'))->assertOk()->collect('data')->pluck('like', 'type');
        $this->assertSame(['recommendAccept', null], [$possible['recommendAcceptInternal'], $possible->get('recommendSendToExternalReview', 'not offered')]);
        $this->decide(PressDecision::RecommendSendToExternalReview)->assertCreated()->assertJsonPath('data.label', 'Send to External Review');
        $this->assertSame(WorkflowStage::InternalReview, $this->submission->stage_id);
    }

    public function test_who_only_recommends_can_begin_the_internal_review_but_not_pass_it_over(): void
    {
        $this->submission->stageAssignments()->where('user_id', $this->editor->id)->update(['recommend_only' => 1]);

        $this->as($this->editor)->getJson($this->to('possibleDecisions'))->assertOk()->assertJsonPath('data.*.type', ['sendToInternalReview']);
        $this->postJson($this->to('decisions'), ['decision' => 'skipInternalReview'])->assertForbidden();
        $this->decide(PressDecision::SendToInternalReview)->assertCreated();
    }

    public function test_each_review_has_guidelines_of_its_own(): void
    {
        $this->press->update(['internal_review_guidelines' => ['en' => '<p>Think of our lists.</p>'], 'review_guidelines' => ['en' => '<p>Be fair.</p>']]);
        $guidelines = fn (ReviewAssignment $review) => $this->as($review->reviewer)->getJson($this->url("me/reviewAssignments/$review->id"))->assertOk()->json('data.guidelines.en');

        $this->as($this->editor)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->assertSame('<p>Think of our lists.</p>', $guidelines($this->ask($this->person('Rosalind', 'Quillfeather', 'internalReviewer'))));

        $this->as($this->editor)->decide(DecisionType::SendToReview)->assertCreated();
        $this->assertSame('<p>Be fair.</p>', $guidelines($this->ask($this->person('Dorothea', 'Naysayer', 'externalReviewer'))));
    }

    public function test_each_review_asks_reviewers_of_its_own(): void
    {
        $colleague = $this->person('Rosalind', 'Quillfeather', 'internalReviewer');
        $expert = $this->person('Dorothea', 'Naysayer', 'externalReviewer');
        $people = fn (string $pool) => $this->getJson($this->to("reviewerCandidates?reviewRoundId={$this->round()['id']}&pool=$pool"))->assertOk()->json('data.*.id');
        $roles = fn () => $this->getJson($this->to("reviewRounds/{$this->round()['id']}/newAssignment"))->assertOk()->json('data.userGroups.*.id');

        $this->as($this->editor)->decide(PressDecision::SendToInternalReview)->assertCreated();
        $this->assertSame([[$colleague->id], [$this->group('internalReviewer')->id]], [$people('reviewers'), $roles()]);
        // Nobody becomes a reviewer of both by accident.
        $this->assertEqualsCanonicalizing([$this->manager->id, $this->editor->id, $this->author->id], $people('others'));

        $this->decide(DecisionType::SendToReview)->assertCreated();
        $this->assertSame([[$expert->id], [$this->group('externalReviewer')->id]], [$people('reviewers'), $roles()]);
    }

    public function test_each_review_asks_only_authors_whose_account_is_not_disabled(): void
    {
        $this->press->update(['notify_all_authors' => true]);
        $second = $this->person('Rosalind', 'Quillfeather', 'author');
        $this->addParticipant($second, 'author');
        Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id, 'email' => 'quillfeather@example.org']);
        $message = ['subject' => 'What do you say?', 'body' => '<p>Hello {$recipientName}</p>'];
        $asked = fn () => $this->sentMail()->filter(fn (Email $email) => $email->getSubject() === $message['subject'])->values();

        foreach ([PressDecision::SendToInternalReview, DecisionType::SendToReview] as $number => $decision) {
            $this->as($this->editor)->decide($decision)->assertCreated();
            $this->review($this->ask($this->person("Reviewer$number", "Naysayer$number", $number === 0 ? 'internalReviewer' : 'externalReviewer')));
            $this->as($this->editor)->postJson($this->to('reviewAssignments/'.ReviewAssignment::query()->max('review_id').'/confirm'))->assertOk();
            $request = $this->to("reviewRounds/{$this->round()['id']}/authorResponse/request");

            User::query()->whereKey([$this->author->id, $second->id])->update(['disabled' => 1]);
            $this->assertSame([[], false], [$this->round()['authorResponse']['authors'], $this->round()['can']['requestAuthorResponse']]);
            $this->postJson($request, ['message' => $message])->assertConflict()->assertJsonPath('code', 'no_authors');
            $this->assertCount(2 * $number, $asked());

            User::query()->whereKey($this->author->id)->update(['disabled' => 0]);
            $this->assertSame(['Ambrose Vexley'], array_column($this->round()['authorResponse']['authors'], 'name'));
            $this->postJson($request, ['message' => $message])->assertOk();
            $this->assertCount(2 * $number + 2, $asked());
            $this->assertStringContainsString('Hello Ambrose Vexley<', $asked()[2 * $number]->getHtmlBody());
            $this->assertSame('quillfeather@example.org', $asked()[2 * $number + 1]->getTo()[0]->getAddress());
            $this->assertStringContainsString('was sent to Ambrose Vexley from', $asked()[2 * $number + 1]->getHtmlBody());
        }
    }
}

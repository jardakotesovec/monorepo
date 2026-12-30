<?php

namespace Tests\Feature\Review;

use App\Jats\JatsArticle;
use Illuminate\Support\Facades\Event;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\ReviewSubmitted;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewFormResponse;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Xml\XmlDocument;

final class ReviewContentApiTest extends ReviewTestCase
{
    public function test_an_editor_reads_what_a_reviewer_wrote(): void
    {
        $recommendation = ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id, 'title' => ['en' => 'Take it']]);
        $review = $this->submitted(['reviewer_recommendation_id' => $recommendation->id, 'competing_interests' => '<p>We are friends</p>', 'competing_interests_declared' => true]);
        $this->comment($review, 'Good<script>x</script>', true);
        $this->comment($review, 'But boring', false);

        $this->getJson("$this->url/reviewAssignments/$review->id/review")
            ->assertOk()
            ->assertJsonPath('data.recommendation.id', $recommendation->id)
            ->assertJsonPath('data.comments.0.text', 'Good')
            ->assertJsonPath('data.comments.0.isForAuthor', true)
            ->assertJsonPath('data.comments.1.isForAuthor', false)
            ->assertJsonPath('data.competingInterests.text', '<p>We are friends</p>')
            ->assertJsonPath('data.form', null)
            ->assertJsonCount(1, 'data.recommendations');
    }

    public function test_an_editor_confirms_a_review_and_takes_it_back(): void
    {
        $review = $this->submitted();
        $url = "$this->url/reviewAssignments/$review->id";

        $this->getJson($url)->assertJsonPath('data.status', 'received');
        $this->postJson("$url/view")->assertOk()->assertJsonPath('data.status', 'viewed');
        $this->postJson("$url/view")->assertOk();
        $this->postJson("$url/confirm")->assertOk()->assertJsonPath('data.status', 'complete')->assertJsonPath('data.isConfirmed', true)->assertJsonFragment(['thank']);
        $this->assertSame(ReviewRoundStatus::ReviewsCompleted, $this->round->refresh()->status);
        $this->postJson("$url/confirm")->assertConflict();
        $this->postJson("$url/revertConfirmation")->assertOk()->assertJsonPath('data.isConfirmed', false)->assertJsonPath('data.confirmedAt', null);
        $this->assertSame(
            [SubmissionLogEvent::ReviewConfirmed, SubmissionLogEvent::ReviewUnconsidered],
            $this->submission->eventLog()->orderBy('log_id')->get()->map->event_type->all(),
        );
    }

    public function test_a_review_without_a_recommendation_cannot_be_confirmed_if_the_journal_has_some(): void
    {
        ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id, 'status' => true]);
        $review = $this->submitted();

        $this->postJson("$this->url/reviewAssignments/$review->id/confirm")->assertConflict()->assertJsonPath('code', 'recommendation_missing');
    }

    public function test_a_review_is_rated_once_it_is_there(): void
    {
        $review = $this->accepted();
        $url = "$this->url/reviewAssignments/$review->id/rating";

        $this->putJson($url, ['rating' => 4])->assertConflict();
        $review->update(['date_completed' => now()]);
        $this->putJson($url, ['rating' => 6])->assertJsonValidationErrors('rating');
        $this->putJson($url, ['rating' => 4])->assertOk()->assertJsonPath('data.rating', 4);
        $this->putJson($url, ['rating' => null])->assertOk()->assertJsonPath('data.rating', null);
    }

    public function test_an_editor_answers_for_the_reviewer(): void
    {
        $review = $this->review();
        $url = "$this->url/reviewAssignments/$review->id/respond";

        $this->postJson($url)->assertJsonValidationErrors('isAccepted');
        $this->postJson($url, ['isAccepted' => true])->assertOk()->assertJsonPath('data.status', 'accepted');
        $this->postJson($url, ['isAccepted' => false])->assertConflict();
        $event = $this->submission->eventLog()->sole();
        $this->assertSame(SubmissionLogEvent::ReviewAccepted, $event->event_type);
        $this->assertSame($this->editor->id, $event->user_id);
    }

    public function test_handing_in_what_the_reviewer_had_written_is_the_work_of_the_editor(): void
    {
        $review = $this->accepted();
        ReviewComment::factory()->create(['assoc_id' => $review->id, 'submission_id' => $this->submission->id, 'comments' => 'Mine', 'viewable' => true]);

        $this->patchJson("$this->url/reviewAssignments/$review->id/review", [])->assertOk()
            ->assertJsonPath('data.isSubmitted', true)->assertJsonPath('data.lastModifiedBy', 'Edda Editor')
            ->assertJsonPath('data.competingInterests.isAsked', false);
        $this->journal->update(['competing_interests' => ['en' => '<p>Tell us</p>']]);
        $this->getJson("$this->url/reviewAssignments/$review->id/review")->assertJsonPath('data.competingInterests.isAsked', true);
    }

    public function test_an_editor_hands_in_a_review_for_the_reviewer(): void
    {
        Event::fake([ReviewSubmitted::class]);
        $recommendation = ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id, 'status' => true]);
        $review = $this->accepted();
        $url = "$this->url/reviewAssignments/$review->id/review";

        $this->patchJson($url, ['commentForAuthor' => 'By email'])->assertJsonValidationErrors('recommendationId');
        $this->patchJson($url, ['commentForAuthor' => 'By email', 'recommendationId' => $recommendation->id])
            ->assertOk()
            ->assertJsonPath('data.isSubmitted', true)
            ->assertJsonPath('data.lastModifiedBy', 'Edda Editor');
        Event::assertDispatched(ReviewSubmitted::class);

        // What is not sent stays. An empty text goes.
        $this->patchJson($url, ['commentForEditor' => 'Added'])->assertOk()->assertJsonCount(2, 'data.comments');
        $this->patchJson($url, ['commentForAuthor' => ''])->assertOk()->assertJsonCount(1, 'data.comments')->assertJsonPath('data.recommendation.id', $recommendation->id);
        $this->assertSame(1, $this->submission->eventLog()->where('event_type', SubmissionLogEvent::ReviewReady)->count());
        $this->patchJson($url, ['answers' => [1 => 'x']])->assertJsonValidationErrors('answers');
    }

    public function test_answers_to_a_form(): void
    {
        $form = ReviewForm::factory()->create(['assoc_id' => $this->journal->id]);
        $text = ReviewFormElement::factory()->for($form)->create(['required' => true, 'seq' => 1]);
        $boxes = ReviewFormElement::factory()->for($form)->choice(ReviewFormElementType::Checkboxes, 'A', 'B', 'C')->create(['seq' => 2]);
        $radio = ReviewFormElement::factory()->for($form)->choice(ReviewFormElementType::RadioButtons, 'Yes', 'No')->create(['seq' => 3, 'included' => false]);
        $foreign = ReviewFormElement::factory()->create();
        $review = $this->submitted(['review_form_id' => $form->id]);
        $url = "$this->url/reviewAssignments/$review->id/review";

        $this->patchJson($url, ['answers' => [$boxes->id => [0]]])->assertJsonValidationErrors("answers.$text->id");
        $this->patchJson($url, ['answers' => [$text->id => 'x', $foreign->id => 'y']])->assertJsonValidationErrors('answers');
        $this->patchJson($url, ['answers' => [$text->id => 'x', $radio->id => 7]])->assertJsonValidationErrors("answers.$radio->id");
        $this->patchJson($url, ['commentForAuthor' => 'x'])->assertJsonValidationErrors('commentForAuthor');
        $this->patchJson($url, ['answers' => [$text->id => 'Fine', $boxes->id => [0, 2], $radio->id => 1]])
            ->assertOk()
            ->assertJsonPath('data.form.questions.0.answer', 'Fine')
            ->assertJsonPath('data.form.questions.1.answer', [0, 2])
            ->assertJsonPath('data.form.questions.1.options.2', ['value' => 2, 'label' => ['en' => 'C']])
            ->assertJsonPath('data.form.questions.2.answer', 1);
        $this->assertSame(1, EventLogEntry::where('assoc_type', $review->getMorphClass())->where('assoc_id', $review->id)->where('event_type', SubmissionLogEvent::ReviewFormResponseModified)->count());
    }

    public function test_the_authors_read_only_what_is_meant_for_them(): void
    {
        $form = ReviewForm::factory()->create(['assoc_id' => $this->journal->id]);
        $shown = ReviewFormElement::factory()->for($form)->create(['included' => true, 'question' => ['en' => 'Shown?']]);
        $hidden = ReviewFormElement::factory()->for($form)->create(['included' => false, 'question' => ['en' => 'Secret?']]);
        $withForm = $this->released(['review_form_id' => $form->id]);
        ReviewFormResponse::factory()->create(['review_id' => $withForm->id, 'review_form_element_id' => $shown->id, 'response_value' => 'Open words']);
        ReviewFormResponse::factory()->create(['review_id' => $withForm->id, 'review_form_element_id' => $hidden->id, 'response_value' => 'Hidden words']);
        $open = $this->released();
        $this->comment($open, 'For all', true);
        $this->comment($open, 'Hidden comment', false);
        $anonymous = $this->released(['review_method' => ReviewMethod::Anonymous], $this->reviewer('Invisible', 'invisible@example.org'));
        $this->comment($anonymous, 'Hidden anonymous', true);
        $unconfirmed = $this->submitted(['review_method' => ReviewMethod::Open], $this->reviewer('Early', 'early@example.org'));
        $this->comment($unconfirmed, 'Hidden early', true);
        $this->accepted(['review_method' => ReviewMethod::Open], $this->reviewer('Busy', 'busy@example.org'));

        $this->actAs($this->author);
        $response = $this->getJson("$this->url/reviews")->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.form.questions.0.answer', 'Open words')
            ->assertJsonPath('data.1.comments.0.text', 'For all');

        foreach (['Hidden', 'Secret', 'Invisible', 'Early', 'Busy'] as $word) {
            $this->assertStringNotContainsString($word, $response->getContent());
        }

        $this->actAs($this->reviewer('Other', 'other@example.org'));
        $this->getJson("$this->url/reviews")->assertForbidden();
    }

    public function test_the_list_for_authors_needs_no_more_queries_when_it_is_longer(): void
    {
        $this->comment($this->released(), 'x', true);
        $this->actAs($this->author);
        $this->assertSameQueries("$this->url/reviews", fn () => array_map(fn () => $this->comment($this->released(), 'x', true), range(1, 4)));
    }

    public function test_an_editor_decides_whether_the_authors_can_read_a_comment(): void
    {
        $review = $this->submitted();
        $comment = $this->comment($review, 'Private', false);
        $foreign = $this->comment($this->submitted(), 'Other', false);

        $this->patchJson("$this->url/reviewAssignments/$review->id/comments/$comment->id", ['isForAuthor' => true])->assertOk()->assertJsonPath('data.comments.0.isForAuthor', true);
        $this->patchJson("$this->url/reviewAssignments/$review->id/comments/$foreign->id", ['isForAuthor' => true])->assertNotFound();
    }

    public function test_a_review_is_exported(): void
    {
        $first = $this->submitted([], $this->reviewer('Alpha', 'alpha@example.org'));
        $review = $this->submitted([], $this->reviewer('Beta', 'beta@example.org'));
        $this->comment($review, '<p>1 &lt; 2 &amp; 3'."\x0B".'</p>', true);
        $this->comment($review, 'Hidden words', false);
        $url = "$this->url/reviewAssignments/$review->id/export";
        // The DTD wants an ISSN.
        $this->journal->update(['online_issn' => '2049-3630']);

        $xml = $this->get("$url?format=xml", ['Accept' => 'application/xml'])->assertOk()->assertHeader('Content-Disposition', "attachment; filename=\"review-$review->id.xml\"")->getContent();
        $this->assertSame([], XmlDocument::dtdErrors($xml, base_path(JatsArticle::DIRECTORY)));
        $document = simplexml_load_string($xml);
        $this->assertNotFalse($document);
        $this->assertSame('On moss', (string) $document->front->{'article-meta'}->{'title-group'}->{'article-title'});
        $this->assertStringContainsString('Rita Beta', $xml);
        $this->assertSame('1 < 2 & 3', (string) $document->xpath('//custom-meta[meta-name="submission-comments"]/meta-value')[0]);

        foreach (['xml', 'html'] as $format) {
            $forAuthor = $this->get("$url?format=$format&forAuthor=1")->assertOk()->getContent();
            $this->assertStringContainsString('Reviewer: B', $forAuthor);
            $this->assertStringNotContainsString('Beta', $forAuthor);
            $this->assertStringNotContainsString('Hidden words', $forAuthor);
        }

        $pdf = $this->get("$url?format=pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf')->getContent();
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->getJson("$url?format=doc")->assertJsonValidationErrors('format');
        $first->update(['date_completed' => null]);
        $this->getJson("$this->url/reviewAssignments/$first->id/export?format=xml")->assertConflict();
    }

    public function test_a_manager_who_reviews_does_not_see_the_other_reviews(): void
    {
        $review = $this->submitted();
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->actAs($manager);
        $this->getJson("$this->url/reviewAssignments/$review->id")->assertOk();

        $this->giveRole($manager, Role::Reviewer, $this->journal);
        $this->review(['review_method' => ReviewMethod::DoubleAnonymous], $manager);
        $this->getJson("$this->url/reviewAssignments/$review->id")->assertForbidden();
        $this->getJson("$this->url/reviewAssignments/$review->id/review")->assertForbidden();
    }

    public function test_the_attachments_of_open_reviews_are_for_the_authors_too(): void
    {
        $open = $this->released();
        $hidden = $this->submitted();
        $files = array_map(fn (ReviewAssignment $review) => SubmissionFile::factory()->inStage(FileStage::ReviewAttachment)->create([
            'submission_id' => $this->submission->id, 'assoc_type' => $review->getMorphClass(), 'assoc_id' => $review->id,
        ]), [$open, $hidden]);

        $this->actAs($this->author);
        $this->getJson("$this->url/files?reviewAssignmentId=$open->id")->assertOk()->assertJsonPath('data.0.id', $files[0]->id);
        $this->assertSame([], $this->getJson("$this->url/files?reviewAssignmentId=$hidden->id")->json('data') ?? []);
    }

    private function comment(ReviewAssignment $review, string $text, bool $forAuthor): ReviewComment
    {
        return ReviewComment::factory()->create(['assoc_id' => $review->id, 'submission_id' => $review->submission_id, 'comments' => $text, 'viewable' => $forAuthor]);
    }
}

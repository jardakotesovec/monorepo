<?php

namespace Tests\Feature\Review;

use App\Models\Issue;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

final class OwnReviewApiTest extends ReviewTestCase
{
    private User $me;

    private string $own;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->me = $this->reviewer();
        $this->own = "{$this->urlOfJournal()}/me/reviewAssignments";
        $this->actAs($this->me);
    }

    public function test_the_lists(): void
    {
        $in = fn (WorkflowStage $stage, SubmissionStatus $status, array $review) => $this->review([
            'review_round_id' => ReviewRound::factory()->create([
                'submission_id' => Submission::factory()->create(['context_id' => $this->journal->id, 'stage_id' => $stage, 'status' => $status])->id,
            ])->id, ...$review,
        ], $this->me)->id;
        [$review, $queued] = [WorkflowStage::Review, SubmissionStatus::Queued];
        $done = ['date_confirmed' => now(), 'date_completed' => now()];
        $open = $in($review, $queued, []);
        $accepted = $in($review, $queued, ['date_confirmed' => now()]);
        $completed = $in(WorkflowStage::Copyediting, $queued, $done);
        $declined = $in($review, $queued, ['declined' => true, 'date_confirmed' => now()]);
        $published = $in(WorkflowStage::Production, SubmissionStatus::Published, $done);
        $archived = $in(WorkflowStage::Production, $queued, ['date_confirmed' => now()]);
        $in($review, $queued, ['cancelled' => true]);
        $this->review(reviewer: $this->reviewer('Other', 'other@example.org'));
        ReviewAssignment::factory()->create(['reviewer_id' => $this->me->id]);
        $lists = [
            'actionRequired' => [$open, $accepted],
            'all' => [$open, $accepted, $completed],
            'completed' => [$completed],
            'declined' => [$declined],
            'published' => [$published],
            'archived' => [$archived],
        ];

        foreach ($lists as $view => $ids) {
            $this->assertEqualsCanonicalizing($ids, $this->getJson("$this->own?view=$view")->assertOk()->json('data.*.id'), $view);
        }

        $this->getJson("{$this->urlOfJournal()}/me/reviewAssignmentViews")->assertOk()
            ->assertJsonPath('data.0', ['view' => 'actionRequired', 'label' => 'Action Required by me', 'count' => 2])
            ->assertJsonPath('data.*.count', array_map(count(...), array_values($lists)));
        $this->assertSame([$open, $accepted, $completed], $this->getJson("$this->own?view=all&sort=submissionId")->json('data.*.id'));
        $this->assertSame([$completed, $accepted, $open], $this->getJson("$this->own?view=all&sort=-submissionId")->json('data.*.id'));
        $this->getJson("$this->own?view=mine&sort=title")->assertJsonValidationErrors(['view', 'sort']);
        $this->assertCount(2, $this->getJson($this->own)->json('data'));
    }

    public function test_the_list_is_filtered(): void
    {
        $review = $this->review([], $this->me);
        $section = Section::factory()->for($this->journal)->create();
        $category = Category::factory()->for($this->journal)->create();
        $issue = Issue::factory()->for($this->journal)->published()->create();
        $submission = Submission::factory()->create(['context_id' => $this->journal->id, 'stage_id' => WorkflowStage::Review]);
        $submission->update(['date_last_activity' => now()->subDays(20)]);
        $submission->currentPublication->update(['section_id' => $section->id, 'issue_id' => $issue->id]);
        $submission->currentPublication->categories()->attach($category);
        $old = $this->review(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $submission->id])->id], $this->me);
        $list = fn (string $query) => $this->getJson("$this->own?$query")->assertOk()->json('data.*.id');

        $this->assertEqualsCanonicalizing([$review->id, $old->id], $list(''));
        foreach (["sectionIds[]=$section->id", "categoryIds[]=$category->id", "issueIds[]=$issue->id", 'daysInactive=10'] as $filter) {
            $this->assertSame([$old->id], $list($filter), $filter);
        }
        $this->assertSame([], $list("sectionIds[]=$section->id&search=moss"));
        $this->getJson("$this->own?sectionIds[]=".Section::factory()->create()->id)->assertJsonValidationErrors('sectionIds.0');
    }

    public function test_the_list_never_names_the_authors(): void
    {
        $review = $this->review([], $this->me);

        $this->getJson("$this->own?search=moss")->assertOk()->assertJsonPath('data.0.title', 'On moss')
            ->assertJsonPath('data.0.status', 'awaitingResponse')
            ->assertJsonPath('data.0.can', ['respond' => true, 'write' => false]);
        $this->getJson("$this->own?search=$review->submission_id")->assertOk()->assertJsonCount(1, 'data');
        // That something is found would say who wrote it.
        $this->getJson("$this->own?search=Silva")->assertOk()->assertJsonCount(0, 'data');
        $this->assertStringNotContainsString('Silva', $this->getJson($this->own)->getContent());
        $this->assertSameQueries($this->own, function () {
            foreach (range(1, 4) as $i) {
                $submission = Submission::factory()->create(['context_id' => $this->journal->id, 'stage_id' => WorkflowStage::Review]);
                $this->review(['review_round_id' => ReviewRound::factory()->create(['submission_id' => $submission->id, 'publication_id' => $submission->current_publication_id])->id], $this->me);
            }
        });
    }

    /** @return array<string, array{ReviewMethod, bool}> */
    public static function methods(): array
    {
        return [
            'open' => [ReviewMethod::Open, true],
            'anonymous' => [ReviewMethod::Anonymous, true],
            'double anonymous' => [ReviewMethod::DoubleAnonymous, false],
        ];
    }

    public function test_all_reviews_of_a_submission_are_found(): void
    {
        $first = $this->submitted([], $this->me);
        $second = $this->review(['declined' => true, 'date_confirmed' => now(), 'date_assigned' => now()->addDay()], $this->me);
        $this->review(['cancelled' => true], $this->me);
        $this->review(reviewer: $this->reviewer('Other', 'other@example.org'));
        $elsewhere = ReviewRound::factory()->create(['submission_id' => Submission::factory()->create(['context_id' => $this->journal->id])->id]);
        $this->review(['review_round_id' => $elsewhere->id], $this->me);

        $this->assertSame([$second->id, $first->id], $this->getJson("$this->own?submissionId={$this->submission->id}")->assertOk()->json('data.*.id'));
        $this->getJson("$this->own?submissionId={$this->submission->id}&view=declined")->assertJsonCount(1, 'data');
        $this->getJson("$this->own?submissionId=x")->assertUnprocessable();
    }

    #[DataProvider('methods')]
    public function test_the_method_says_whether_the_reviewer_knows_the_authors(ReviewMethod $method, bool $known): void
    {
        $file = SubmissionFile::factory()->inStage(FileStage::ReviewFile)->create([
            'submission_id' => $this->submission->id, 'uploader_user_id' => $this->author->id, 'name' => ['en' => 'silva-moss.pdf'],
        ]);
        $review = $this->accepted(['review_method' => $method], $this->me);
        $review->files()->attach($file);
        $this->submission->currentPublication->update([
            'keywords' => ['en' => ['moss']], 'supporting_agencies' => ['en' => ['Silva Fund']],
            'funding_statement' => ['en' => 'Paid by the Silva Fund'], 'data_availability' => ['en' => 'Ask Silva'],
        ]);
        $this->comment($review, 'Mine');
        $other = $this->submitted([], $this->reviewer('Colleague', 'colleague@example.org'));
        $this->comment($other, 'Theirs');

        $response = $this->getJson("$this->own/$review->id")->assertOk()
            ->assertJsonPath('data.submission.title', 'On moss')
            ->assertJsonPath('data.submission.keywords.en.0.name', 'moss')
            ->assertJsonPath('data.submission.authors', $known ? ['Ana Silva'] : null)
            ->assertJsonPath('data.submission.supportingAgencies.en.0.name', $known ? 'Silva Fund' : null)
            ->assertJsonMissingPath('data.submission.funders')
            ->assertJsonPath('data.submission.fundingStatement.en', $known ? 'Paid by the Silva Fund' : null)
            ->assertJsonPath('data.files.0.id', $file->id)
            ->assertJsonPath('data.commentForAuthor', 'Mine');
        $letter = $this->getJson("$this->own/$review->id/declineLetter")->assertOk();

        if (! $known) {
            $this->assertStringNotContainsStringIgnoringCase('silva', $response->getContent());
        }

        $this->assertStringNotContainsStringIgnoringCase('silva', $letter->getContent());
        $this->assertStringNotContainsString('Colleague', $response->getContent());
        $this->assertStringNotContainsString('Theirs', $response->getContent());
        // What the editors think of the review is not for the reviewer.
        $this->assertArrayNotHasKey('rating', $response->json('data'));
        $this->assertArrayNotHasKey('considered', $response->json('data'));
    }

    public function test_reviews_of_others_and_cancelled_ones_are_not_found(): void
    {
        $theirs = $this->review(reviewer: $this->reviewer('Other', 'other@example.org'));
        $cancelled = $this->accepted(['cancelled' => true], $this->me);
        $elsewhere = ReviewAssignment::factory()->create(['reviewer_id' => $this->me->id]);
        $elsewhereToo = Journal::factory()->create();

        foreach ([$theirs, $cancelled, $elsewhere] as $review) {
            $this->getJson("$this->own/$review->id")->assertNotFound();
            $this->postJson("$this->own/$review->id/accept")->assertNotFound();
            $this->postJson("$this->own/$review->id/submit")->assertNotFound();
        }

        $this->getJson("/api/v2/journals/$elsewhereToo->path/me/reviewAssignments")->assertForbidden();
        $this->actAs($this->userWithRole(Role::Reader, $this->journal));
        $this->getJson($this->own)->assertForbidden();
    }

    public function test_a_reviewer_accepts(): void
    {
        $this->journal->update(['competing_interests' => ['en' => '<p>Tell us</p>'], 'privacy_statement' => ['en' => '<p>We keep data</p>']]);
        $review = $this->review([], $this->me);

        $this->getJson("$this->own/$review->id")->assertJsonPath('data.needsPrivacyConsent', true)->assertJsonPath('data.competingInterests.isAnswered', false);
        $this->postJson("$this->own/$review->id/accept")->assertJsonValidationErrors(['competingInterests', 'privacyConsent']);
        $this->postJson("$this->own/$review->id/accept", ['competingInterests' => '<p>We are friends</p>', 'privacyConsent' => true])
            ->assertOk()
            ->assertJsonPath('data.status', 'accepted')
            ->assertJsonPath('data.step', 2)
            ->assertJsonPath('data.competingInterests.text', '<p>We are friends</p>')
            ->assertJsonPath('data.can', ['respond' => false, 'write' => true]);
        $this->postJson("$this->own/$review->id/decline", ['privacyConsent' => true])->assertConflict();

        $this->assertCount(1, $this->sentMail('editor@example.org'));
        $this->assertSame(SubmissionLogEvent::ReviewAccepted, $this->submission->eventLog()->sole()->event_type);
    }

    public function test_a_reviewer_declines(): void
    {
        // Nobody has to agree to the use of data in order to say no.
        $this->journal->update(['privacy_statement' => ['en' => '<p>We keep data</p>']]);
        $review = $this->review([], $this->me);

        $response = $this->postJson("$this->own/$review->id/decline", ['message' => ['subject' => 'No', 'body' => '<p>By {$authors}</p>']])
            ->assertOk()
            ->assertJsonPath('data.status', 'declined')
            ->assertJsonMissingPath('data.submission');

        $this->assertStringContainsString('Ana Silva', $this->sentMail('editor@example.org')->sole()->getHtmlBody());
        $this->assertStringNotContainsString('Silva', $response->getContent().$this->getJson("$this->own/$review->id")->assertOk()->getContent());
        $this->assertSame(ReviewRoundStatus::PendingReviewers, $this->round->refresh()->status);
        $this->patchJson("$this->own/$review->id/draft", ['commentForAuthor' => 'x'])->assertConflict();
    }

    public function test_without_an_editor_the_journal_hears_the_answer(): void
    {
        $this->journal->update(['contact_email' => 'office@example.org']);
        $this->submission->stageAssignments()->where('user_id', $this->editor->id)->delete();
        $review = $this->review([], $this->me);

        $this->postJson("$this->own/$review->id/accept")->assertOk();
        $this->assertCount(1, $this->sentMail('office@example.org'));
    }

    public function test_a_review_is_saved_and_submitted(): void
    {
        $recommendation = ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id, 'status' => true]);
        $inactive = ReviewerRecommendation::factory()->create(['context_id' => $this->journal->id, 'status' => false]);
        $review = $this->review([], $this->me);

        $this->patchJson("$this->own/$review->id/draft", ['commentForAuthor' => 'x'])->assertConflict();
        $this->postJson("$this->own/$review->id/accept")->assertOk();
        $this->patchJson("$this->own/$review->id/draft", ['commentForAuthor' => 'First', 'commentForEditor' => 'Private', 'step' => 3])
            ->assertOk()->assertJsonPath('data.commentForAuthor', 'First')->assertJsonPath('data.step', 3);
        // A text can be emptied, and the step does not go back.
        $this->patchJson("$this->own/$review->id/draft", ['commentForEditor' => '', 'step' => 1])
            ->assertOk()->assertJsonPath('data.commentForEditor', null)->assertJsonPath('data.commentForAuthor', 'First')->assertJsonPath('data.step', 3);
        $this->assertCount(1, $this->sentMail());

        $this->postJson("$this->own/$review->id/submit")->assertJsonValidationErrors('recommendationId');
        $this->postJson("$this->own/$review->id/submit", ['recommendationId' => $inactive->id])->assertJsonValidationErrors(['recommendationId' => 'Must select a recommendation']);
        $this->postJson("$this->own/$review->id/submit", ['recommendationId' => $recommendation->id, 'commentForAuthor' => 'Final'])
            ->assertOk()->assertJsonPath('data.status', 'submitted')->assertJsonPath('data.step', 4)->assertJsonPath('data.can.write', false);

        $this->assertSame(ReviewRoundStatus::ReviewsReady, $this->round->refresh()->status);
        $this->assertSame(ReviewConsideration::New, $review->refresh()->considered);
        $this->assertCount(2, $this->sentMail('editor@example.org'));
        $this->patchJson("$this->own/$review->id/draft", ['commentForAuthor' => 'More'])->assertConflict();
        $this->postJson("$this->own/$review->id/submit", ['recommendationId' => $recommendation->id])->assertConflict();
        $this->assertSame('Final', $review->comments()->where('viewable', 1)->sole()->comments);
    }

    public function test_a_form_is_answered(): void
    {
        $form = ReviewForm::factory()->create(['assoc_id' => $this->journal->id]);
        $text = ReviewFormElement::factory()->for($form)->create(['required' => true]);
        $choice = ReviewFormElement::factory()->for($form)->choice(ReviewFormElementType::Dropdown, 'Yes', 'No')->create(['required' => true]);
        $review = $this->accepted(['review_form_id' => $form->id], $this->me);

        $this->getJson("$this->own/$review->id")->assertJsonPath('data.form.questions.1.options.1', ['value' => 1, 'label' => ['en' => 'No']]);
        $this->patchJson("$this->own/$review->id/draft", ['answers' => [$text->id => 'So far']])->assertOk()->assertJsonPath('data.form.questions.0.answer', 'So far');
        $this->postJson("$this->own/$review->id/submit")->assertJsonValidationErrors("answers.$choice->id")->assertJsonMissingValidationErrors("answers.$text->id");
        // The first option has the number 0, which is an answer as well.
        $this->postJson("$this->own/$review->id/submit", ['answers' => [$choice->id => 0]])->assertOk()->assertJsonPath('data.form.questions.1.answer', 0);
    }

    public function test_files_can_be_kept_until_the_reviewer_accepts(): void
    {
        $this->journal->update(['restrict_reviewer_file_access' => true]);
        $review = $this->review([], $this->me);
        $review->files()->attach(SubmissionFile::factory()->inStage(FileStage::ReviewFile)->create(['submission_id' => $this->submission->id]));

        $this->getJson("$this->own/$review->id")->assertJsonPath('data.files', null);
        $this->postJson("$this->own/$review->id/accept")->assertOk()->assertJsonCount(1, 'data.files');
    }

    public function test_earlier_reviews_can_be_read(): void
    {
        $first = $this->submitted([], $this->me);
        $this->comment($first, 'In round one');
        $first->files()->attach(SubmissionFile::factory()->inStage(FileStage::ReviewFile)->create(['submission_id' => $this->submission->id]));
        $second = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 2]);
        $review = $this->submitted(['review_round_id' => $second->id, 'round' => 2], $this->me);
        $third = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 3]);
        $declined = $this->review(['review_round_id' => $third->id, 'round' => 3, 'declined' => true, 'date_confirmed' => now()], $this->me);
        $fourth = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 4]);
        $last = $this->accepted(['review_round_id' => $fourth->id, 'round' => 4], $this->me);

        $this->getJson("$this->own/$review->id")->assertJsonPath('data.previousReviews', [
            ['id' => $first->id, 'round' => 1, 'declinedAt' => null, 'submittedAt' => now()->toIso8601String()],
        ]);
        $this->getJson("$this->own/$last->id")->assertJsonPath('data.previousReviews.*.id', [$first->id, $review->id, $declined->id])
            ->assertJsonPath('data.previousReviews.2.submittedAt', null)->assertJsonPath('data.previousReviews.2.declinedAt', now()->toIso8601String());
        $this->getJson("$this->own/$first->id")->assertOk()->assertJsonPath('data.commentForAuthor', 'In round one')->assertJsonPath('data.can.write', false)
            ->assertJsonCount(1, 'data.files');
    }

    public function test_nothing_can_be_written_after_the_submission_has_moved_on(): void
    {
        $review = $this->accepted([], $this->me);
        $this->submission->update(['stage_id' => WorkflowStage::Copyediting]);

        $this->getJson("$this->own/$review->id")->assertOk()->assertJsonPath('data.status', 'closed')->assertJsonPath('data.can.write', false);
        $this->postJson("$this->own/$review->id/submit")->assertConflict();
    }

    private function comment(ReviewAssignment $review, string $text): void
    {
        ReviewComment::factory()->create(['assoc_id' => $review->id, 'submission_id' => $review->submission_id, 'comments' => $text, 'viewable' => true]);
    }
}

<?php

namespace Tests\Feature\Api;

use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SubmissionActivityApiTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->url = "/api/v2/journals/{$this->submission->context->path}/submissions/{$this->submission->id}/activity";
    }

    public function test_events_and_emails_are_listed_together_newest_first(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->submission->context));
        $author = $this->person('Ana', 'Author');
        $this->event(['user_id' => $author->id, 'date_logged' => '2026-01-01 10:00:00']);
        $this->email(['sender_id' => null, 'subject' => 'Thank you', 'date_sent' => '2026-01-02 10:00:00', 'event_type' => EmailLogEvent::SubmissionAcknowledgement]);
        $this->event(['user_id' => null, 'date_logged' => '2026-01-03 10:00:00', 'event_type' => SubmissionLogEvent::Published, 'message' => 'publication.event.published']);
        EventLogEntry::factory()->create();

        $this->getJson("$this->url?perPage=2")->assertOk()
            ->assertJsonPath('meta', ['page' => 1, 'perPage' => 2, 'lastPage' => 2, 'total' => 3])
            ->assertJsonPath('data.0.type', 'published')
            ->assertJsonPath('data.0.actor', null)
            ->assertJsonPath('data.1.kind', 'email')
            ->assertJsonPath('data.1.type', 'submissionAcknowledgement')
            ->assertJsonPath('data.1.text', 'Thank you');

        $this->getJson("$this->url?perPage=2&page=2")->assertOk()->assertJsonCount(1, 'data')->assertJson(['data' => [[
            'kind' => 'event', 'type' => 'submitted', 'actor' => 'Ana Author', 'text' => 'Article submitted', 'hasChanges' => false,
        ]]]);

        $this->getJson("$this->url?perPage=500&page=0")->assertUnprocessable()->assertJsonValidationErrors(['perPage', 'page']);
    }

    public function test_permissions(): void
    {
        $this->getJson($this->url)->assertUnauthorized();

        foreach ([Role::Author, Role::Assistant] as $role) {
            $this->assign($user = User::factory()->create()->fresh(), $this->submission, $role);
            Sanctum::actingAs($user);
            $this->getJson($this->url)->assertForbidden();
        }

        $this->assign($editor = User::factory()->create()->fresh(), $this->submission, Role::SectionEditor);
        Sanctum::actingAs($editor);
        $this->getJson($this->url)->assertOk();
    }

    public function test_a_manager_who_reviews_without_knowing_the_authors_does_not_get_it(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->giveRole($manager, Role::Reviewer, $this->submission->context);
        $this->review($manager, ReviewMethod::DoubleAnonymous);

        Sanctum::actingAs($manager);
        $this->getJson($this->url)->assertForbidden();
    }

    public function test_the_activity_of_another_journal_is_not_found(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $other = Submission::factory()->create();
        $this->giveRole($manager, Role::Manager, $other->context);
        Sanctum::actingAs($manager);

        $this->getJson(str_replace("/{$this->submission->id}/", "/$other->id/", $this->url))->assertNotFound();
        $entry = EventLogEntry::factory()->create();
        $email = EmailLogEntry::factory()->create();
        $this->getJson("$this->url/events/$entry->id/changes")->assertNotFound();
        $this->getJson("$this->url/emails/$email->id")->assertNotFound();
    }

    public function test_an_email_is_shown_without_the_keys_in_its_links(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->submission->context));
        $email = $this->email(['body' => '<p>Dear Rita, <a href="https://j.org/invitation/accept?id=5&amp;key=Secret123">accept</a><script>x()</script></p>']);

        $response = $this->getJson("$this->url/emails/$email->id")->assertOk()
            ->assertJsonPath('data.to', $email->recipients)
            ->assertJsonPath('data.subject', $email->subject);

        $this->assertStringContainsString('invitation/accept?id', $response->json('data.body'));
        $this->assertStringNotContainsString('Secret123', $response->json('data.body'));
        $this->assertStringNotContainsString('script', $response->json('data.body'));
    }

    public function test_corrections_of_a_review_are_part_of_it_and_can_be_compared(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->submission->context));
        $review = $this->review(User::factory()->create(), ReviewMethod::Anonymous);
        $comment = ReviewComment::factory()->create(['assoc_id' => $review->id, 'submission_id' => $this->submission->id]);
        $this->event([
            'assoc_type' => $comment->getMorphClass(), 'assoc_id' => $comment->id,
            'event_type' => SubmissionLogEvent::ReviewCommentsModified, 'message' => SubmissionLogEvent::ReviewCommentsModified->message(),
            'reviewer_comments_old' => '<p>Bad</p>', 'reviewer_comments_new' => '<p>Good</p>',
        ]);
        $form = $this->event([
            'assoc_type' => $review->getMorphClass(), 'assoc_id' => $review->id,
            'event_type' => SubmissionLogEvent::ReviewFormResponseModified, 'message' => SubmissionLogEvent::ReviewFormResponseModified->message(),
            'review_form_response_old' => ['7' => ['question' => '<p>New?</p>', 'answer' => 1, 'elementType' => 5, 'possibleResponses' => ['Yes', 'No'], 'selectedResponses' => [1]]],
            'review_form_response_new' => ['7' => ['question' => '<p>New?</p>', 'answer' => 0, 'elementType' => 5, 'possibleResponses' => ['Yes', 'No'], 'selectedResponses' => [0]]],
        ]);

        $list = $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.1.hasChanges', true);

        $this->getJson("$this->url/events/{$list->json('data.1.id')}/changes")->assertOk()
            ->assertJsonPath('data', [['label' => 'Reviewer Comments', 'before' => '<p>Bad</p>', 'after' => '<p>Good</p>']]);
        $this->getJson("$this->url/events/$form->id/changes")->assertOk()
            ->assertJsonPath('data', [['label' => 'New?', 'before' => 'No', 'after' => 'Yes']]);
    }

    public function test_a_manager_who_is_an_author_does_not_learn_who_reviews(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->assign($manager, $this->submission, Role::Author);
        $rita = $this->person('Rita', 'Reviewer');
        $olga = $this->person('Olga', 'Open');
        $hidden = $this->review($rita, ReviewMethod::Anonymous);
        $open = $this->review($olga, ReviewMethod::Open);

        $this->event([
            'user_id' => $rita->id, 'event_type' => SubmissionLogEvent::ReviewAccepted, 'message' => 'log.review.reviewAccepted',
            'review_assignment_id' => $hidden->id, 'reviewer_name' => 'Rita Reviewer', 'round' => 1, 'is_translated' => null,
        ]);
        // Without the id of the review nobody can tell whether it is open.
        $this->event(['event_type' => SubmissionLogEvent::ReviewerAssigned, 'message' => 'log.review.reviewerAssigned', 'reviewer_name' => 'Rita Reviewer', 'round' => 1]);
        $this->event(['event_type' => SubmissionLogEvent::ReviewerReminded, 'message' => 'submission.event.reviewer.reviewerReminded', 'recipient_name' => 'Rita Reviewer']);
        $this->event(['event_type' => null, 'message' => 'Rita Reviewer was invited', 'is_translated' => true]);
        $this->event([
            'user_id' => $manager->id, 'impersonated_user_id' => $rita->id, 'event_type' => SubmissionLogEvent::FileUploaded,
            'message' => 'submission.event.fileUploaded', 'file_stage' => FileStage::ReviewAttachment, 'filename' => ['en' => 'rita.pdf'], 'username' => $rita->username,
        ]);
        // Not about the review, but done by the reviewer.
        $this->event([
            'user_id' => $rita->id, 'event_type' => SubmissionLogEvent::FileUploaded, 'message' => 'submission.event.fileUploaded',
            'file_stage' => FileStage::Discussion, 'filename' => ['en' => 'rita.pdf'], 'username' => $rita->username,
        ]);
        $correction = $this->event([
            'assoc_type' => $hidden->getMorphClass(), 'assoc_id' => $hidden->id, 'event_type' => SubmissionLogEvent::ReviewRecommendationModified, 'user_id' => $rita->id,
        ]);
        $foreign = $this->email(['date_failed' => now(), 'subject' => 'Rita Reviewer accepted', 'event_type' => null]);
        $received = $this->email(['subject' => 'We received your submission', 'bcc_recipients' => 'rita@example.org']);
        $received->recipientUsers()->attach($manager);
        $this->event([
            'user_id' => $olga->id, 'event_type' => SubmissionLogEvent::ReviewAccepted, 'message' => 'log.review.reviewAccepted',
            'review_assignment_id' => $open->id, 'reviewer_name' => 'Olga Open', 'round' => 1,
        ]);

        Sanctum::actingAs($manager);
        $response = $this->getJson($this->url)->assertOk()->assertJsonCount(8, 'data');

        $this->assertStringNotContainsStringIgnoringCase('rita', $response->content());
        $this->assertStringNotContainsString($rita->username, $response->content());
        $this->assertStringContainsString('Anonymous Reviewer', $response->content());
        $this->assertStringContainsString('We received your submission', $response->content());
        $this->assertStringContainsString('Olga Open', $response->content());
        $this->getJson("$this->url/events/$correction->id/changes")->assertNotFound();
        $this->getJson("$this->url/emails/$foreign->id")->assertNotFound();
        $this->getJson("$this->url/emails/$received->id")->assertOk()->assertJsonPath('data.bcc', null);

        // The same for somebody who may know.
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->submission->context));
        $this->assertStringContainsString('Rita Reviewer', $this->getJson($this->url)->assertJsonCount(10, 'data')->content());
        $this->assertNotNull($this->getJson("$this->url/emails/$foreign->id")->assertOk()->json('data.failedAt'));
        $this->assertNull($this->getJson("$this->url/emails/$received->id")->assertOk()->json('data.failedAt'));
    }

    public function test_the_list_does_not_query_per_entry(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->submission->context));
        $count = fn () => count($this->queriesOf(fn () => $this->getJson($this->url)->assertOk()));

        $this->event(['impersonated_user_id' => User::factory()]);
        $this->email();
        $before = $count();
        foreach (range(1, 6) as $ignored) {
            $this->event(['impersonated_user_id' => User::factory()]);
            $this->email();
        }

        $this->assertLessThanOrEqual(21, $before);
        $this->assertLessThanOrEqual($before, $count());
    }

    private function person(string $given, string $family): User
    {
        return User::factory()->create(['given_name' => ['en' => $given], 'family_name' => ['en' => $family]]);
    }

    private function review(User $reviewer, ReviewMethod $method): ReviewAssignment
    {
        return ReviewAssignment::factory()->create([
            'review_round_id' => $this->submission->reviewRounds()->first() ?? ReviewRound::factory()->for($this->submission)->create(),
            'reviewer_id' => $reviewer->id, 'review_method' => $method,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    private function event(array $attributes = []): EventLogEntry
    {
        return EventLogEntry::factory()->create(['assoc_id' => $this->submission->id, ...$attributes]);
    }

    /** @param array<string, mixed> $attributes */
    private function email(array $attributes = []): EmailLogEntry
    {
        return EmailLogEntry::factory()->create(['assoc_id' => $this->submission->id, ...$attributes]);
    }
}

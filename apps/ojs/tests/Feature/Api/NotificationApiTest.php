<?php

namespace Tests\Feature\Api;

use App\Enums\PaymentType;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\NotificationChannel;
use Pkp\Core\Enums\NotificationLevel;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Payments\PaymentData;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class NotificationApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private User $user;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->user = User::factory()->create()->fresh();
        $this->url = "/api/v2/journals/{$this->journal->path}/me/notifications";
    }

    public function test_it_lists_what_the_user_is_told_in_all_journals(): void
    {
        Sanctum::actingAs($this->user);
        $submission = $this->submission('On <i>birds</i>');
        $other = $this->notification(NotificationType::EditorAssigned, $submission, ['date_created' => '2026-01-01']);
        $this->notification(NotificationType::NewVersion, $submission, ['context_id' => $this->journal->id, 'date_read' => now()]);
        $this->notification(NotificationType::NewVersion, $submission, ['level' => NotificationLevel::Normal]);
        UserNotification::factory()->create(['type' => NotificationType::NewVersion]);

        $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.isRead', true);

        $this->getJson("$this->url?isRead=false")->assertOk()->assertJsonCount(1, 'data')->assertJson(['data' => [[
            'id' => $other->id,
            'type' => 'editorAssigned',
            'isRead' => false,
            'text' => 'You have been assigned as an editor to the submission "On birds".',
            'title' => 'On birds',
            'context' => ['path' => $submission->context->path],
            'about' => ['type' => 'submission', 'id' => $submission->id, 'submissionId' => $submission->id],
        ]]]);

        $this->getJson("$this->url?isRead=0")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$this->url?isRead=maybe")->assertUnprocessable()->assertJsonValidationErrors('isRead');
        $this->getJson("$this->url/unreadCount")->assertOk()->assertExactJson(['data' => ['unread' => 1]]);
    }

    public function test_it_says_what_each_is_about(): void
    {
        Sanctum::actingAs($this->user);
        $submission = $this->submission('Birds');
        $this->assign($this->user, $submission, Role::Author);
        $task = EditorialTask::factory()->create(['assoc_id' => $submission->id, 'title' => 'Figures & <scale>']);
        $task->participants()->create(['user_id' => $this->user->id]);
        $writer = User::factory()->create(['given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Author']]);
        $note = ['assoc_type' => $task->getMorphClass(), 'assoc_id' => $task->id, 'user_id' => $writer->id];
        Note::factory()->create([...$note, 'contents' => '<p>Please send &lt;them&gt;</p>', 'is_headnote' => true]);
        Note::factory()->create([...$note, 'contents' => '<p>Done</p>']);
        $review = ReviewAssignment::factory()->create();
        $payment = OpenPayment::factory()->create(['payment_data' => new PaymentData(PaymentType::Publication, $submission->context_id, '10.00', 'EUR', $this->user->id, $submission->id)]);

        $texts = [
            'Ana Author started a discussion: Figures & <scale>: Please send <them>' => [NotificationType::NewTask, $task, $submission->id],
            'Ana Author replied to Figures & <scale>: Done' => [NotificationType::TaskActivity, $task, $submission->id],
            'Review pending.' => [NotificationType::ReviewAssignment, $review, $review->submission_id],
            'The publication fee is due for payment.' => [NotificationType::PaymentRequired, $payment, $submission->id],
            'A new version of your submission, "Birds", was published.' => [NotificationType::PublicationPublished, $submission->currentPublication, $submission->id],
        ];

        foreach ($texts as $text => [$type, $about, $submissionId]) {
            $id = $this->notification($type, $about)->id;
            $answer = $this->patchJson("$this->url/$id", ['isRead' => true])->assertOk();
            $this->assertSame([$text, $submissionId], [$answer->json('data.text'), $answer->json('data.about.submissionId')]);
        }

        $report = $this->notification(NotificationType::EditorialReport, null, ['contents' => 'Report of May']);
        $gone = $this->notification(NotificationType::ReviewAssignment, $review, ['assoc_id' => 999999]);
        $this->patchJson("$this->url/$report->id", ['isRead' => true])->assertJsonPath('data.text', 'Report of May')->assertJsonPath('data.about', null);
        $this->patchJson("$this->url/$gone->id", ['isRead' => true])->assertJsonPath('data.text', 'Review pending.')->assertJsonPath('data.about', null);
    }

    public function test_a_discussion_that_goes_on_without_the_user_is_not_mentioned(): void
    {
        Sanctum::actingAs($this->user);
        $submission = $this->submission();
        $this->assign($this->user, $submission, Role::Author);
        $task = EditorialTask::factory()->create(['assoc_id' => $submission->id]);
        $task->participants()->create(['user_id' => $this->user->id]);
        $about = $this->notification(NotificationType::TaskActivity, $task);
        $other = $this->notification(NotificationType::NewVersion, $submission);
        $this->getJson($this->url)->assertOk()->assertJsonPath('meta.total', 2);

        $this->user->memberships()->update(['date_end' => now()->subDay()]);
        app(AccessResolver::class)->forget();

        $this->getJson($this->url)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $other->id);
        $this->getJson("$this->url/unreadCount")->assertJsonPath('data.unread', 1);
        $this->patchJson("$this->url/$about->id", ['isRead' => true])->assertNotFound();
    }

    public function test_it_leads_to_the_page_for_the_reader(): void
    {
        Sanctum::actingAs($this->user);
        $submission = $this->submission();
        $path = $submission->context->path;
        $review = ReviewAssignment::factory()->create(['reviewer_id' => $this->user->id]);
        $url = fn (NotificationType $type, $about) => $this->patchJson("$this->url/{$this->notification($type, $about, ['context_id' => $submission->context_id])->id}", ['isRead' => true])->assertOk()->json('data.url');

        $this->giveRole($this->user, Role::Author, $submission->context);
        $this->assertStringEndsWith("/$path/en/dashboard/mySubmissions?workflowSubmissionId=$submission->id", $url(NotificationType::NewVersion, $submission));
        $this->giveRole($this->user, Role::SectionEditor, $submission->context);
        app(AccessResolver::class)->forget();
        $this->assertStringEndsWith("/$path/en/dashboard/editorial?workflowSubmissionId=$submission->id", $url(NotificationType::EditorAssigned, $submission));
        $this->assertStringEndsWith("/reviewer/submission/$review->submission_id?reviewId=$review->id", $url(NotificationType::ReviewAssignment, $review));
        $this->assertStringEndsWith("/$path/en/stats/editorial", $url(NotificationType::EditorialReport, $submission->context));
        $this->assertStringEndsWith("/$path/en/article/view/$submission->id/version/{$submission->current_publication_id}", $url(NotificationType::PublicationPublished, $submission->currentPublication));

        $comment = UserComment::factory()->create(['publication_id' => $submission->current_publication_id, 'context_id' => $submission->context_id]);
        $report = UserCommentReport::factory()->create(['user_comment_id' => $comment->id]);
        $this->assertStringEndsWith("/$path/en/management/settings/userComments?commentId=$comment->id", $url(NotificationType::UserCommentPosted, $comment));
        $this->assertStringEndsWith("/userComments?commentId=$comment->id&reportId=$report->id", $url(NotificationType::UserCommentReported, $report));

        // A discussion of a stage that is over
        $this->assign($this->user, $submission, Role::SectionEditor);
        $task = EditorialTask::factory()->create(['assoc_id' => $submission->id, 'stage_id' => WorkflowStage::Submission]);
        $task->participants()->create(['user_id' => $this->user->id]);
        $this->assertStringEndsWith("/dashboard/editorial?workflowSubmissionId=$submission->id&workflowMenuKey=workflow_submission", $url(NotificationType::NewTask, $task));
    }

    public function test_it_marks_and_deletes_them(): void
    {
        Sanctum::actingAs($this->user);
        $submission = $this->submission();
        [$one, $two, $three] = array_map(fn () => $this->notification(NotificationType::NewVersion, $submission), range(1, 3));
        $foreign = UserNotification::factory()->create(['type' => NotificationType::NewVersion]);

        $this->patchJson("$this->url/$one->id", ['isRead' => true])->assertOk()->assertJsonPath('data.isRead', true);
        $this->patchJson("$this->url/$one->id", ['isRead' => false])->assertOk()->assertJsonPath('data.isRead', false);
        $this->patchJson("$this->url/$one->id", [])->assertUnprocessable()->assertJsonValidationErrors('isRead');

        $this->patchJson($this->url, ['isRead' => true, 'ids' => [$one->id, $two->id, $foreign->id]])->assertOk()->assertExactJson(['data' => ['unread' => 1]]);
        $this->patchJson($this->url, ['isRead' => true, 'ids' => []])->assertOk()->assertJsonPath('data.unread', 1);
        $this->patchJson($this->url, ['isRead' => true])->assertOk()->assertJsonPath('data.unread', 0);
        $this->patchJson($this->url, ['isRead' => true, 'ids' => ['x']])->assertUnprocessable();

        $this->deleteJson("$this->url/$three->id")->assertNoContent();
        $this->assertSame(2, $this->user->notifications()->count());
        $this->assertNull($foreign->fresh()->date_read);
    }

    public function test_notifications_of_others_are_not_found(): void
    {
        $foreign = UserNotification::factory()->create(['type' => NotificationType::NewVersion]);
        $this->getJson($this->url)->assertUnauthorized();

        Sanctum::actingAs($this->user);
        $this->patchJson("$this->url/$foreign->id", ['isRead' => true])->assertNotFound();
        $this->deleteJson("$this->url/$foreign->id")->assertNotFound();
    }

    public function test_the_list_does_not_query_per_notification(): void
    {
        Sanctum::actingAs($this->user);
        $add = function (): void {
            $this->notification(NotificationType::ReviewAssignment, ReviewAssignment::factory()->create());
            $this->notification(NotificationType::NewVersion, $this->submission());
            $submission = $this->submission();
            $this->assign($this->user, $submission, Role::SectionEditor);
            $task = EditorialTask::factory()->create(['assoc_id' => $submission->id]);
            $task->participants()->create(['user_id' => $this->user->id]);
            Note::factory()->create(['assoc_type' => $task->getMorphClass(), 'assoc_id' => $task->id, 'is_headnote' => true]);
            $this->notification(NotificationType::NewTask, $task);
        };
        $count = fn () => count($this->queriesOf(fn () => $this->getJson($this->url)->assertOk()));

        $add();
        $before = $count();
        array_map($add, range(1, 3));

        $this->assertLessThanOrEqual($before, $count());
    }

    public function test_preferences(): void
    {
        $url = "/api/v2/journals/{$this->journal->path}/me/notificationPreferences";
        $this->getJson($url)->assertUnauthorized();
        Sanctum::actingAs($this->user);
        NotificationOptOut::factory()->create([
            'user_id' => $this->user->id, 'context_id' => $this->journal->id, 'setting_name' => NotificationChannel::Any, 'setting_value' => NotificationType::TaskActivity,
        ]);

        $preferences = $this->getJson($url)->assertOk()->collect('data')->keyBy('type');
        $this->assertSame([
            'type' => 'newTask', 'label' => 'Discussion added.', 'category' => 'submissions', 'delivery' => 'appAndEmail', 'options' => ['none', 'app', 'appAndEmail'],
        ], $preferences['newTask']);
        $this->assertSame('none', $preferences['taskActivity']['delivery']);
        $this->assertSame(['none', 'email'], $preferences['newAnnouncement']['options']);

        $changed = $this->patchJson($url, ['newTask' => 'app', 'newAnnouncement' => 'none'])->assertOk()->collect('data')->pluck('delivery', 'type');
        $this->assertSame(['app', 'none', 'none', 'email'], [$changed['newTask'], $changed['newAnnouncement'], $changed['taskActivity'], $changed['issuePublished']]);

        $this->patchJson($url, ['newAnnouncement' => 'app', 'reviewAssignment' => 'none', 'newTask' => 'often'])
            ->assertUnprocessable()->assertJsonValidationErrors(['newAnnouncement', 'reviewAssignment', 'newTask']);
    }

    public function test_the_statistics_report_is_offered_only_if_the_journal_sends_it(): void
    {
        $this->journal->update(['editorial_stats_email' => false]);
        Sanctum::actingAs($this->user);

        $types = $this->getJson("/api/v2/journals/{$this->journal->path}/me/notificationPreferences")->assertOk()->json('data.*.type');

        $this->assertNotContains('editorialReport', $types);
        $this->assertContains('editorialReminder', $types);
    }

    private function submission(string $title = 'Birds'): Submission
    {
        $submission = Submission::factory()->create();
        $publication = $submission->currentPublication ?? Publication::factory()->for($submission)->create();
        $publication->update(['title' => ['en' => $title]]);
        $submission->update(['current_publication_id' => $publication->id]);

        return $submission->fresh();
    }

    /** @param array<string, mixed> $attributes */
    private function notification(NotificationType $type, ?Model $about, array $attributes = []): UserNotification
    {
        return UserNotification::factory()->create([
            'user_id' => $this->user->id, 'type' => $type,
            'assoc_type' => $about?->getMorphClass(), 'assoc_id' => $about?->getKey(),
            'context_id' => $about instanceof Submission ? $about->context_id : $this->journal->id,
            ...$attributes,
        ]);
    }
}

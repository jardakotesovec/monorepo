<?php

namespace Tests\Feature\Workflow;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\TaskDueInterval;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionStageChanged;
use Pkp\Core\Events\SubmissionSubmitted;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Tests\ReadsSentMail;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class TaskApiTest extends TestCase
{
    use ReadsSentMail, RefreshDatabase;

    private Submission $submission;

    private User $editor;

    private User $author;

    private User $assistant;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createSite();
        $this->submission = Submission::factory()->create(['stage_id' => WorkflowStage::Review]);
        $this->editor = $this->person('editor', Role::SectionEditor);
        $this->author = $this->person('author', Role::Author);
        $this->assistant = $this->person('assistant', Role::Assistant);
        $this->url = "/api/v2/journals/{$this->submission->context->path}/submissions/{$this->submission->id}";
        Sanctum::actingAs($this->editor);
    }

    public function test_a_discussion_is_begun_and_answered(): void
    {
        $upload = $this->upload('Plan.pdf', $this->editor);

        $task = $this->create(['participantIds' => [$this->editor->id, $this->author->id], 'text' => '<p>Dear {$recipientName}, how is it?</p>', 'uploadIds' => [$upload->id]])
            ->assertCreated()
            ->assertJsonPath('data.status', 'inProgress')
            ->assertJsonPath('data.creator.id', $this->editor->id)
            ->assertJsonPath('data.messages.0.isFirst', true)
            ->assertJsonPath('data.messages.0.text', '<p>Dear Auth Or, how is it?</p>')
            ->assertJsonPath('data.messages.0.files.0.name.en', 'Plan.pdf')
            ->assertJsonPath('data.can', ['update' => true, 'updateText' => true, 'delete' => true, 'start' => false, 'close' => true, 'reopen' => false, 'reply' => true, 'viewHistory' => true])
            ->json('data.id');

        // Who has written it is not told.
        $this->assertCount(0, $this->sentMail('editor@example.org'));
        $email = $this->sentMail('author@example.org')->sole();
        $this->assertSame('Next steps', $email->getSubject());
        $this->assertSame(['Plan.pdf'], $this->attachmentsOf($email));
        $this->assertStringContainsString('/dashboard/mySubmissions?workflowSubmissionId=', $email->getHtmlBody());
        $this->assertSame([NotificationType::NewTask], $this->notificationsOf($this->author));

        Sanctum::actingAs($this->author);
        $this->postJson("$this->url/tasks/$task/messages", ['text' => '<p>Fine</p>', 'uploadIds' => [$this->upload('Answer.pdf', $this->author)->id]])
            ->assertCreated()
            ->assertJsonPath('data.messageCount', 2)
            ->assertJsonPath('data.messages.1.author.id', $this->author->id)
            ->assertJsonPath('data.messages.1.can.delete', true)
            ->assertJsonPath('data.can.update', false);

        $this->assertStringContainsString('Fine', $this->sentMail('editor@example.org')->sole()->getHtmlBody());
        $this->assertStringContainsString('/dashboard/editorial?workflowSubmissionId=', $this->sentMail('editor@example.org')->sole()->getHtmlBody());
        $this->assertSame([NotificationType::TaskActivity], $this->notificationsOf($this->editor));
        $this->assertSame(
            [TaskLogEvent::Created, TaskLogEvent::FileUploaded, TaskLogEvent::FileUploaded, TaskLogEvent::NotePosted],
            EditorialTask::sole()->eventLog()->orderBy('log_id')->get()->pluck('event_type')->all(),
        );
    }

    public function test_whoever_does_not_work_on_the_submission_any_more_gets_no_messages(): void
    {
        $task = $this->create()->assertCreated()->json('data.id');
        $this->assertCount(1, $this->sentMail('author@example.org'));
        $this->author->memberships()->update(['date_end' => now()->subMinute()]);
        app(AccessResolver::class)->forget();

        $this->postJson("$this->url/tasks/$task/messages", ['text' => '<p>For your eyes only</p>'])->assertCreated();

        $this->assertCount(1, $this->sentMail('author@example.org'));
        $this->assertSame([NotificationType::NewTask], $this->notificationsOf($this->author));
    }

    public function test_a_task_has_a_date_and_somebody_who_does_it(): void
    {
        $this->create(['type' => 'task'])->assertUnprocessable()->assertJsonValidationErrors(['dueDate', 'responsibleId']);
        $this->create(['type' => 'task', 'dueDate' => now()->subDay()->toDateString(), 'responsibleId' => $this->editor->id])
            ->assertUnprocessable()->assertJsonValidationErrors(['dueDate']);
        $this->create(['type' => 'task', 'dueDate' => now()->toDateString(), 'responsibleId' => $this->author->id, 'participantIds' => [$this->editor->id]])
            ->assertUnprocessable()->assertJsonValidationErrors(['responsibleId']);

        $id = $this->create(['type' => 'task', 'dueDate' => now()->addDay()->toDateString(), 'participantIds' => [$this->editor->id, $this->assistant->id], 'responsibleId' => $this->assistant->id])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.responsibleId', $this->assistant->id)
            ->assertJsonPath('data.can.start', true)
            ->json('data.id');

        Sanctum::actingAs($this->assistant);
        $this->postJson("$this->url/tasks/$id/start")->assertOk()->assertJsonPath('data.status', 'inProgress')->assertJsonPath('data.starter.id', $this->assistant->id);
        $this->postJson("$this->url/tasks/$id/start")->assertConflict();

        $this->travel(1)->days();
        $this->getJson("$this->url/tasks/$id")->assertJsonPath('data.isOverdue', false);
        $this->travel(1)->days();
        $this->getJson("$this->url/tasks/$id")->assertJsonPath('data.isOverdue', true);

        // An overdue task can still be changed.
        $this->patchJson("$this->url/tasks/$id", ['title' => 'New name', 'dueDate' => now()->subDay()->toDateString()])->assertOk()->assertJsonPath('data.title', 'New name');

        $this->postJson("$this->url/tasks/$id/close")->assertOk()->assertJsonPath('data.status', 'closed')->assertJsonPath('data.isOverdue', false)->assertJsonPath('data.can.reopen', false);
        $this->patchJson("$this->url/tasks/$id", ['title' => 'Too late'])->assertConflict()->assertJsonPath('code', 'task_closed');
        $this->postJson("$this->url/tasks/$id/reopen")->assertForbidden();

        Sanctum::actingAs($this->editor);
        $this->postJson("$this->url/tasks/$id/reopen")->assertOk()->assertJsonPath('data.status', 'inProgress');
    }

    public function test_the_body_is_validated(): void
    {
        $stranger = $this->userWithRole(Role::SectionEditor, $this->submission->context);

        $this->postJson("$this->url/tasks", [])->assertUnprocessable()->assertJsonValidationErrors(['stage', 'type', 'title', 'text', 'participantIds']);
        $this->create(['participantIds' => [$this->editor->id]])->assertUnprocessable()->assertJsonValidationErrors('participantIds');
        $this->create(['participantIds' => [$this->author->id, $this->assistant->id]])->assertUnprocessable()->assertJsonValidationErrors('participantIds');
        $this->create(['participantIds' => [$this->editor->id, $stranger->id]])->assertUnprocessable()->assertJsonValidationErrors('participantIds');
        $this->create(['text' => '<p> </p>', 'dueDate' => now()->toDateString(), 'uploadIds' => [$this->upload('a.pdf', $this->author)->id], 'submissionFileIds' => [SubmissionFile::factory()->create()->id]])
            ->assertUnprocessable()->assertJsonValidationErrors(['text', 'dueDate', 'uploadIds.0', 'submissionFileIds.0']);
        $this->create(['templateId' => EditorialTaskTemplate::factory()->create()->id])->assertUnprocessable()->assertJsonValidationErrors('templateId');

        // Authors have files of their own only.
        Sanctum::actingAs($this->author);
        $this->create(['submissionFileIds' => [$this->file()->id]])->assertUnprocessable()->assertJsonValidationErrors('submissionFileIds.0');
        $this->assertSame(0, EditorialTask::count());
    }

    public function test_a_discussion_can_become_a_task(): void
    {
        $id = $this->create()->json('data.id');

        $this->patchJson("$this->url/tasks/$id", ['type' => 'task'])->assertUnprocessable()->assertJsonValidationErrors(['dueDate', 'responsibleId']);
        $this->patchJson("$this->url/tasks/$id", ['type' => 'task', 'dueDate' => now()->addWeek()->toDateString(), 'responsibleId' => $this->author->id])
            ->assertOk()->assertJsonPath('data.type', 'task')->assertJsonPath('data.status', 'pending')->assertJsonPath('data.responsibleId', $this->author->id);
        $this->patchJson("$this->url/tasks/$id", ['type' => 'discussion'])->assertUnprocessable();

        // Whoever is responsible can change it, but not what somebody else wrote.
        Sanctum::actingAs($this->author);
        $this->patchJson("$this->url/tasks/$id", ['title' => 'Mine'])->assertOk()->assertJsonPath('data.can.updateText', false);
        $this->patchJson("$this->url/tasks/$id", ['text' => '<p>Other</p>'])->assertUnprocessable()->assertJsonValidationErrors('text');
        $this->patchJson("$this->url/tasks/$id", ['participantIds' => [$this->editor->id]])->assertUnprocessable()->assertJsonValidationErrors('responsibleId');

        $this->getJson("$this->url/tasks/$id/activity")->assertOk()->assertJsonPath('data.*.type', ['assigned', 'becameTask', 'created']);

        Sanctum::actingAs($this->editor);
        $id = $this->create()->json('data.id');
        $this->patchJson("$this->url/tasks/$id", ['type' => 'task', 'dueDate' => now()->addWeek()->toDateString(), 'responsibleId' => $this->author->id, 'isStarted' => true])
            ->assertOk()->assertJsonPath('data.status', 'inProgress')->assertJsonPath('data.starter.id', $this->editor->id);
        $this->patchJson("$this->url/tasks/$id", ['isStarted' => true])->assertUnprocessable();
    }

    public function test_the_list_tells_the_news(): void
    {
        $news = fn () => $this->getJson("$this->url/tasks")->json('data.0.latestEvents.*.type');
        $id = $this->create()->json('data.id');
        // Those who take part from the start are not named on their own.
        $this->assertSame(['created'], $news());

        $this->postJson("$this->url/tasks/$id/messages", ['text' => '<p>Well?</p>'])->assertCreated();
        $this->assertSame(['notePosted', 'created'], $news());

        $this->travel(8)->days();
        $this->assertSame(['created'], $news());
    }

    public function test_the_history_names_everybody_with_their_roles(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $reviewer = $this->reviewer('rita', ReviewMethod::DoubleAnonymous);
        ReviewAssignment::factory()->create(['review_round_id' => ReviewRound::sole()->id, 'submission_id' => $this->submission->id, 'reviewer_id' => $this->assistant->id, 'review_method' => ReviewMethod::Anonymous, 'date_confirmed' => now()]);
        $role = fn (User $user) => (string) $user->memberships()->with('userGroup')->sole()->userGroup->name;

        $response = $this->as($manager)->create(['participantIds' => [$manager->id, $this->editor->id]])->assertCreated();
        $id = $response->json('data.id');
        $this->assertSame([$role($manager)], array_map(fn (array $name) => $name['en'], collect($response->json('data.participants'))->firstWhere('id', $manager->id)['roles']));
        $this->patchJson("$this->url/tasks/$id", ['participantIds' => [$manager->id, $this->editor->id, $reviewer->id]])->assertOk();
        $this->patchJson("$this->url/tasks/$id", ['participantIds' => [$manager->id, $this->editor->id]])->assertOk();
        $by = "by $manager->username ({$role($manager)}) on";
        $texts = $this->getJson("$this->url/tasks/$id/activity")->json('data.*.text');
        $this->assertStringStartsWith("$reviewer->username ({$role($reviewer)}) removed $by", $texts[0]);
        $this->assertStringStartsWith("$reviewer->username ({$role($reviewer)}) added $by", $texts[1]);
        $this->assertStringContainsString("created $by", $texts[2]);

        // Of an assistant who reviews as well only the first is said: authors read it too.
        $id = $this->as($this->author)->create(['participantIds' => [$this->author->id, $this->editor->id]])->json('data.id');
        $this->patchJson("$this->url/tasks/$id", ['participantIds' => [$this->author->id, $this->editor->id, $this->assistant->id]])->assertOk();
        $this->assertStringStartsWith("{$this->assistant->username} ({$role($this->assistant)}) added", $this->getJson("$this->url/tasks/$id/activity")->json('data.0.text'));
    }

    public function test_everything_that_is_wrong_with_the_participants_is_said_at_once(): void
    {
        $this->as($this->author);

        $this->assertCount(2, $this->create(['participantIds' => [$this->editor->id]])->assertUnprocessable()->json('errors.participantIds'));
        $this->create(['type' => 'task', 'dueDate' => now()->toDateString(), 'participantIds' => [$this->editor->id], 'responsibleId' => $this->author->id])
            ->assertUnprocessable()->assertJsonCount(1, 'errors.participantIds')->assertJsonCount(1, 'errors.responsibleId');
    }

    public function test_only_the_editorial_team_is_offered_the_files_of_the_submission(): void
    {
        $file = $this->file();

        foreach ([[$this->editor, true], [$this->assistant, true], [$this->author, false]] as [$user, $can]) {
            $this->as($user)->getJson($this->url)->assertOk()->assertJsonPath('data.can.attachFiles', $can);
            $this->create(['participantIds' => [$this->editor->id, $user->id === $this->editor->id ? $this->author->id : $user->id], 'submissionFileIds' => [$file->id]])->assertStatus($can ? 201 : 422);
        }
    }

    public function test_a_template_addresses_those_who_join_later(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $manager->patch(['signature' => ['en' => '<p>Mara the manager</p>']])->save();
        $text = '<p>Dear {$recipientName}, about {$submissionTitle}. {$signature}</p>';
        $id = $this->as($manager)->create(['type' => 'task', 'dueDate' => now()->toDateString(), 'responsibleId' => $this->editor->id, 'participantIds' => [$this->editor->id], 'text' => '<p>{$recipientName}, {$signature}</p>'])->json('data.id');
        $this->assertStringContainsString('Mara the manager', EditorialTask::findOrFail($id)->headnote->contents);

        EditorialTaskTemplate::factory()->create(['context_id' => $this->submission->context_id, 'stage_id' => WorkflowStage::Review, 'include' => true, 'description' => ['en' => $text]]);
        SubmissionStageChanged::dispatch($this->submission, WorkflowStage::Submission, $this->editor);
        $task = EditorialTask::query()->whereNull('created_by')->sole();
        $this->assertStringContainsString('Dear {$recipientName}, about', $task->headnote->contents);
        $this->assertStringNotContainsString('{$signature}', $task->headnote->contents);

        $this->patchJson("$this->url/tasks/$task->id", ['participantIds' => [$this->editor->id, $this->author->id]])->assertOk();
        $this->assertStringContainsString("Dear {$this->editor->name()}, {$this->author->name()}, about", $task->refresh()->headnote->contents);

        // What somebody else has written stays as it is.
        $this->as($this->author);
        $id = $this->create(['text' => '<p>{$authors}</p>'])->json('data.id');
        $this->as($manager)->patchJson("$this->url/tasks/$id", ['text' => '<p>{$authors}!</p>'])->assertOk();
        $this->assertStringContainsString('{$authors}', EditorialTask::findOrFail($id)->headnote->contents);
    }

    public function test_a_discussion_that_the_others_have_left_can_be_renamed(): void
    {
        $id = $this->create()->json('data.id');
        EditorialTask::findOrFail($id)->participants()->where('user_id', $this->author->id)->delete();

        $this->patchJson("$this->url/tasks/$id", ['title' => 'Alone', 'participantIds' => [$this->editor->id]])->assertOk()->assertJsonPath('data.title', 'Alone');
        $this->create(['participantIds' => [$this->editor->id]])->assertUnprocessable()->assertJsonValidationErrors('participantIds');
    }

    public function test_who_manages_a_discussion_is_told_to_join_before_answering(): void
    {
        $id = $this->create()->json('data.id');
        $this->as($this->userWithRole(Role::Manager, $this->submission->context))->postJson("$this->url/tasks/$id/messages", ['text' => '<p>a</p>'])
            ->assertForbidden()->assertJsonPath('detail', 'To add a new message, please assign yourself as a participant.');
    }

    public function test_new_participants_get_the_first_message_and_files_can_be_exchanged(): void
    {
        $response = $this->create(['uploadIds' => [$this->upload('Old.pdf', $this->editor)->id]]);
        $id = $response->json('data.id');

        $this->patchJson("$this->url/tasks/$id", [
            'participantIds' => [$this->editor->id, $this->assistant->id],
            'text' => '<p>Corrected</p>',
            'removedFileIds' => [$response->json('data.messages.0.files.0.id')],
            'uploadIds' => [$this->upload('New.pdf', $this->editor)->id],
        ])->assertOk()
            ->assertJsonPath('data.messages.0.text', '<p>Corrected</p>')
            ->assertJsonPath('data.messages.0.files.*.name.en', ['New.pdf']);

        $this->assertStringContainsString('Corrected', $this->sentMail('assistant@example.org')->sole()->getHtmlBody());
        $this->assertCount(1, $this->sentMail('author@example.org'));
        $this->assertSame([], $this->notificationsOf($this->author));
        $this->assertSame(1, SubmissionFile::count());

        Sanctum::actingAs($this->author);
        $this->getJson("$this->url/tasks/$id")->assertForbidden();
        $this->postJson("$this->url/tasks/$id/messages", ['text' => '<p>Hello?</p>'])->assertForbidden();
    }

    public function test_messages_can_be_deleted_for_an_hour_and_by_editors(): void
    {
        $id = $this->create()->json('data.id');
        Sanctum::actingAs($this->author);
        $upload = $this->upload('Wrong.pdf', $this->author);
        $first = $this->postJson("$this->url/tasks/$id/messages", ['text' => '<p>One</p>', 'uploadIds' => [$upload->id]])->json('data.messages');
        $second = $this->postJson("$this->url/tasks/$id/messages", ['text' => '<p>Two</p>'])->json('data.messages.2.id');

        $this->deleteJson("$this->url/tasks/$id/messages/{$first[0]['id']}")->assertForbidden();
        $this->deleteJson("$this->url/tasks/$id/messages/{$first[1]['id']}")->assertNoContent();
        $this->assertSame(0, SubmissionFile::count());

        $this->travel(61)->minutes();
        $this->deleteJson("$this->url/tasks/$id/messages/$second")->assertForbidden();
        Sanctum::actingAs($this->editor);
        $this->deleteJson("$this->url/tasks/$id/messages/$second")->assertNoContent();

        $this->deleteJson("$this->url/tasks/$id")->assertNoContent();
        $this->assertSame(0, DB::table('notes')->count() + DB::table('notifications')->count() + EditorialTask::count());
    }

    public function test_everybody_finds_what_they_take_part_in_and_managers_all(): void
    {
        $mine = $this->create()->json('data.id');
        $other = $this->create(['participantIds' => [$this->editor->id, $this->assistant->id]])->json('data.id');
        $ids = fn () => $this->getJson("$this->url/tasks?stage=review")->assertOk()->json('data.*.id');

        $this->assertSame([$mine, $other], $ids());
        Sanctum::actingAs($this->author);
        $this->assertSame([$mine], $ids());
        $this->getJson("$this->url/tasks/$other")->assertForbidden();
        $this->patchJson("$this->url/tasks/$mine", ['title' => 'a'])->assertForbidden();
        $this->deleteJson("$this->url/tasks/$mine")->assertForbidden();

        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        Sanctum::actingAs($manager);
        $this->assertSame([$mine, $other], $ids());
        $this->postJson("$this->url/tasks/$other/messages", ['text' => '<p>a</p>'])->assertForbidden();
        $this->getJson("$this->url/tasks?stage=copyediting")->assertOk()->assertJsonCount(0, 'data');

        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->submission->context));
        $this->getJson("$this->url/tasks")->assertForbidden();

        Sanctum::actingAs($manager);
        $foreign = EditorialTask::factory()->create();
        $this->getJson("$this->url/tasks/$foreign->id")->assertNotFound();
        $this->deleteJson("$this->url/tasks/$mine/messages/{$this->noteOf($other)}")->assertNotFound();
    }

    public function test_an_anonymous_reviewer_meets_neither_authors_nor_other_reviewers(): void
    {
        $reviewer = $this->reviewer('rita', ReviewMethod::DoubleAnonymous);
        $other = $this->reviewer('otto', ReviewMethod::Anonymous);
        $open = $this->reviewer('olga', ReviewMethod::Open);

        foreach ([$this->author, $other, $open] as $user) {
            $this->create(['participantIds' => [$this->editor->id, $reviewer->id, $user->id]])->assertUnprocessable()->assertJsonValidationErrors('participantIds');
        }
        $this->create(['participantIds' => [$this->editor->id, $open->id, $this->author->id]])->assertCreated();

        // It stays that way when people are exchanged.
        $id = $this->create(['participantIds' => [$this->editor->id, $reviewer->id]])->assertCreated()->json('data.id');
        $this->patchJson("$this->url/tasks/$id", ['participantIds' => [$this->editor->id, $this->author->id]])->assertUnprocessable();
        $this->patchJson("$this->url/tasks/$id", ['participantIds' => [$this->editor->id, $this->assistant->id]])->assertOk();
        $this->patchJson("$this->url/tasks/$id", ['participantIds' => [$this->editor->id, $this->author->id]])->assertUnprocessable();
    }

    public function test_nobody_is_added_after_the_role_has_ended(): void
    {
        $reviewer = $this->reviewer('rita', ReviewMethod::DoubleAnonymous);
        $task = $this->create(['participantIds' => [$this->editor->id, $this->assistant->id]])->assertCreated()->json('data.id');

        foreach ([$reviewer, $this->assistant] as $user) {
            $user->memberships()->update(['date_end' => now()->subDay()]);
        }

        $this->assertEqualsCanonicalizing([$this->editor->id, $this->author->id], $this->getJson("$this->url/taskCandidates?stage=review")->assertOk()->json('data.*.id'));
        $this->create(['participantIds' => [$this->editor->id, $this->assistant->id]])->assertUnprocessable();
        // Whoever took part before does not keep the others from changing it.
        $this->patchJson("$this->url/tasks/$task", ['participantIds' => [$this->editor->id, $this->assistant->id, $this->author->id]])->assertOk();
    }

    public function test_the_candidates_do_not_tell_who_reviews_or_who_wrote(): void
    {
        $reviewer = $this->reviewer('rita', ReviewMethod::DoubleAnonymous);
        $open = $this->reviewer('olga', ReviewMethod::Open);
        $candidates = fn (User $user) => $this->as($user)->getJson("$this->url/taskCandidates?stage=review")->assertOk();

        $this->assertEqualsCanonicalizing(
            [$this->editor->id, $this->author->id, $this->assistant->id, $reviewer->id, $open->id],
            $candidates($this->editor)->json('data.*.id'),
        );
        $this->assertSame($this->author->id, $candidates($this->author)->json('data.0.id'), 'oneself first');
        $this->assertSame([['round' => 1, 'method' => 'doubleAnonymous']], collect($candidates($this->editor)->json('data'))->firstWhere('id', $reviewer->id)['reviews']);
        $this->assertEqualsCanonicalizing([$this->editor->id, $this->author->id, $this->assistant->id, $open->id], $candidates($this->author)->json('data.*.id'));
        $this->assertEqualsCanonicalizing([$this->editor->id, $this->assistant->id, $reviewer->id], $candidates($reviewer)->json('data.*.id'));
        $this->as($reviewer)->getJson("$this->url/taskCandidates?stage=copyediting")->assertForbidden();

        // To the author it is all the same whether somebody reviews or has nothing to do with it.
        $stranger = $this->userWithRole(Role::Reviewer, $this->submission->context);
        $answers = array_map(
            fn (User $user) => $this->as($this->author)->create(['participantIds' => [$this->author->id, $user->id]])->assertUnprocessable()->json('errors'),
            [$reviewer, $stranger],
        );
        $this->assertSame($answers[0], $answers[1]);

        // Not even if that person is there as an editor as well.
        ReviewAssignment::factory()->create(['review_round_id' => ReviewRound::sole()->id, 'submission_id' => $this->submission->id, 'reviewer_id' => $this->assistant->id, 'review_method' => ReviewMethod::Anonymous, 'date_confirmed' => now()]);
        $task = $this->as($this->author)->create(['participantIds' => [$this->author->id, $this->assistant->id]])->assertCreated();
        $this->assertSame([], collect($task->json('data.participants'))->firstWhere('id', $this->assistant->id)['reviews']);
    }

    public function test_nothing_tells_a_reviewer_who_wrote(): void
    {
        Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id, 'family_name' => ['en' => 'Secretson']]);
        $reviewer = $this->reviewer('rita', ReviewMethod::DoubleAnonymous);
        $file = $this->file(['name' => ['en' => 'Secretson 2025.pdf']]);

        // The editor attaches the manuscript and uses a template with the names.
        $response = $this->create(['participantIds' => [$this->editor->id, $reviewer->id], 'text' => '<p>By {$authors}. Please look.</p>', 'submissionFileIds' => [$file->id]])->assertCreated();
        $this->assertStringNotContainsString('Secretson', $this->sentMail('rita@example.org')->sole()->toString());
        $this->assertStringNotContainsString('Secretson', $this->as($reviewer)->getJson("$this->url/tasks/{$response->json('data.id')}")->assertOk()->content());

        // A placeholder of the reviewer is only text.
        $answer = $this->as($reviewer)->create(['participantIds' => [$this->editor->id, $reviewer->id], 'text' => '<p>{$authors}</p>'])->assertCreated();
        $this->assertStringNotContainsString('Secretson', $answer->content());
    }

    public function test_a_reviewer_who_joins_later_does_not_learn_who_wrote(): void
    {
        $reviewer = $this->reviewer('rita', ReviewMethod::DoubleAnonymous);
        $file = $this->file(['name' => ['en' => 'Secretson 2025.pdf']]);
        $id = $this->create(['participantIds' => [$this->editor->id, $this->assistant->id], 'submissionFileIds' => [$file->id]])->assertCreated()
            ->assertJsonPath('data.messages.0.files.0.name.en', 'Secretson 2025.pdf')->json('data.id');

        $this->patchJson("$this->url/tasks/$id", ['type' => 'task', 'dueDate' => now()->addDay()->toDateString(), 'participantIds' => [$this->editor->id, $reviewer->id], 'responsibleId' => $reviewer->id])->assertOk();

        $this->assertStringNotContainsString('Secretson', $this->sentMail('rita@example.org')->sole()->toString());
        $this->as($reviewer);
        $this->assertStringNotContainsString('Secretson', $this->getJson("$this->url/tasks/$id")->assertOk()->content());
        // The responsible participant can read the history too.
        $this->assertStringNotContainsString('Secretson', $this->getJson("$this->url/tasks/$id/activity")->assertOk()->content());
        $this->assertSame('Secretson 2025.pdf', (string) $file->refresh()->name);
    }

    public function test_the_list_needs_few_queries(): void
    {
        $count = function (int $more) {
            foreach (range(1, $more) as $i) {
                $this->create()->assertCreated();
            }

            return count($this->queriesOf(fn () => $this->getJson("$this->url/tasks")->assertOk()));
        };

        $count(1);
        $this->assertSame($count(1), $count(3));
    }

    public function test_templates_are_kept_by_managers(): void
    {
        $journal = $this->submission->context;
        $url = "/api/v2/journals/$journal->path/taskTemplates";
        $group = $this->giveRole($this->editor, Role::Assistant, $journal);
        $body = ['title' => ['en' => 'Copyedit'], 'description' => ['en' => '<p>Please</p>'], 'stage' => 'copyediting', 'type' => 'task', 'dueInterval' => 'twoWeeks', 'userGroupIds' => [$group->id], 'isAddedAutomatically' => true];

        $this->postJson($url, $body)->assertForbidden();
        $this->getJson($url)->assertForbidden();
        $this->getJson("$url/variables")->assertForbidden();

        Sanctum::actingAs($this->userWithRole(Role::Manager, $journal));
        $this->postJson($url, [])->assertUnprocessable()->assertJsonValidationErrors(['title', 'stage', 'type']);
        $this->postJson($url, ['type' => 'task', 'dueInterval' => null, 'userGroupIds' => [$this->giveRole(User::factory()->create(), Role::Assistant, Submission::factory()->create()->context)->id]] + $body)
            ->assertUnprocessable()->assertJsonValidationErrors(['dueInterval', 'userGroupIds.0']);
        $id = $this->postJson($url, $body)->assertCreated()
            ->assertJsonPath('data.userGroupIds', [$group->id])
            ->assertJsonPath('data.dueInterval', 'twoWeeks')
            ->assertJsonPath('data.isAddedAutomatically', true)
            ->json('data.id');
        $this->patchJson("$url/$id", ['type' => 'discussion', 'userGroupIds' => null])->assertOk()
            ->assertJsonPath('data.dueInterval', null)->assertJsonPath('data.userGroupIds', null)->assertJsonPath('data.title.en', 'Copyedit');
        $this->getJson("$url?search=copy please&type=discussion&stage=copyediting")->assertOk()->assertJsonCount(1, 'data');
        $this->getJson("$url?search=nothing")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$url/".EditorialTaskTemplate::factory()->create()->id)->assertNotFound();
        $this->deleteJson("$url/$id")->assertNoContent();
        $this->assertContains('submissionTitle', $this->getJson("$url/variables")->assertOk()->json('data.*.name'));
    }

    public function test_a_task_can_be_begun_from_the_templates_for_ones_role(): void
    {
        $journal = $this->submission->context;
        $group = $this->submission->stageAssignments()->where('user_id', $this->assistant->id)->sole()->user_group_id;
        $open = EditorialTaskTemplate::factory()->create(['context_id' => $journal->id, 'stage_id' => WorkflowStage::Review]);
        $limited = EditorialTaskTemplate::factory()->create(['context_id' => $journal->id, 'stage_id' => WorkflowStage::Review, 'type' => EditorialTaskType::Task, 'due_interval' => TaskDueInterval::OneWeek, 'restrict_to_user_groups' => true]);
        $limited->userGroups()->sync([$group]);

        $this->assertSame([$open->id], $this->getJson("$this->url/taskTemplates?stage=review")->assertOk()->json('data.*.id'));
        $this->as($this->assistant)->getJson("$this->url/taskTemplates?stage=review")->assertOk()
            ->assertJsonPath('data.0.id', $limited->id)
            ->assertJsonPath('data.0.dueDate', now()->addWeek()->toDateString())
            ->assertJsonPath('data.1.id', $open->id);
        $this->assertSame([$limited->id], $this->getJson("$this->url/taskTemplates?search=Tasks")->assertOk()->json('data.*.id'));
        $this->assertSame([$open->id], $this->getJson("$this->url/taskTemplates?search=discussion")->json('data.*.id'));
    }

    public function test_only_the_editorial_side_can_ask_the_team_for_something(): void
    {
        $template = fn (string $key) => EditorialTaskTemplate::factory()->create(['context_id' => $this->submission->context_id, 'stage_id' => WorkflowStage::Review, 'key' => $key])->id;
        [$assign, $discussion] = [$template('EDITOR_ASSIGN_REVIEW'), $template('DISCUSSION_NOTIFICATION_REVIEW')];

        $this->assertSame([$discussion, $assign], $this->getJson("$this->url/taskTemplates")->assertOk()->json('data.*.id'));

        $this->as($this->author)->getJson("$this->url/taskTemplates")->assertOk()->assertJsonPath('data.*.id', [$discussion]);
        $this->as($this->reviewer('rita', ReviewMethod::DoubleAnonymous))->getJson("$this->url/taskTemplates")->assertOk()->assertJsonPath('data.*.id', [$discussion]);
    }

    public function test_automatic_tasks_are_made_once_for_a_stage(): void
    {
        $template = EditorialTaskTemplate::factory()->create(['context_id' => $this->submission->context_id, 'stage_id' => WorkflowStage::Review, 'include' => true, 'type' => EditorialTaskType::Task, 'due_interval' => TaskDueInterval::OneWeek]);
        EditorialTaskTemplate::factory()->create(['context_id' => $this->submission->context_id, 'stage_id' => WorkflowStage::Copyediting, 'include' => true]);
        EditorialTaskTemplate::factory()->create(['stage_id' => WorkflowStage::Review, 'include' => true]);

        SubmissionStageChanged::dispatch($this->submission, WorkflowStage::Submission, $this->editor);
        SubmissionStageChanged::dispatch($this->submission, WorkflowStage::Submission, $this->editor);
        $this->assertCount(0, $this->sentMail());
        SubmissionSubmitted::dispatch($this->submission, $this->author);

        $task = EditorialTask::sole();
        $this->assertSame([$template->id, null, 0], [$task->edit_task_template_id, $task->created_by, $task->participants()->count()]);

        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->as($manager)->postJson("$this->url/tasks/$task->id/start")->assertConflict()->assertJsonPath('code', 'nobody_responsible');
        $this->as($manager)->patchJson("$this->url/tasks/$task->id", ['participantIds' => [$this->editor->id], 'responsibleId' => $this->editor->id])->assertOk();
        $this->as($this->editor)->postJson("$this->url/tasks/$task->id/start")->assertOk();
    }

    /** @param array<string, mixed> $body */
    private function create(array $body = []): TestResponse
    {
        return $this->postJson("$this->url/tasks", [
            'stage' => 'review',
            'type' => 'discussion',
            'title' => 'Next steps',
            'text' => '<p>What now?</p>',
            'participantIds' => [$this->editor->id, $this->author->id],
            ...$body,
        ]);
    }

    private function as(User $user): self
    {
        Sanctum::actingAs($user);

        return $this;
    }

    private function person(string $name, Role $role): User
    {
        $names = ['given_name' => ['en' => ucfirst(substr($name, 0, 4))], 'family_name' => ['en' => ucfirst(substr($name, 4))]];

        return tap(User::factory()->create(['email' => "$name@example.org", ...$names])->fresh(), fn (User $user) => $this->assign($user, $this->submission, $role));
    }

    private function reviewer(string $name, ReviewMethod $method): User
    {
        $round = ReviewRound::query()->first() ?? ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 1]);
        $user = User::factory()->create(['email' => "$name@example.org"])->fresh();
        $this->giveRole($user, Role::Reviewer, $this->submission->context);
        ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'submission_id' => $this->submission->id, 'round' => 1, 'reviewer_id' => $user->id, 'review_method' => $method, 'date_confirmed' => now()]);

        return $user;
    }

    private function upload(string $name, User $user): TemporaryFile
    {
        $upload = TemporaryFile::factory()->create(['user_id' => $user->id, 'original_file_name' => $name]);
        Storage::disk('local')->put($upload->path(), 'content');

        return $upload;
    }

    /** @param array<string, mixed> $attributes */
    private function file(array $attributes = []): SubmissionFile
    {
        $file = SubmissionFile::factory()->create(['submission_id' => $this->submission->id, 'file_stage' => FileStage::Submission, ...$attributes])->fresh();
        Storage::disk('local')->put($file->file->path, 'content');

        return $file;
    }

    /** @return list<NotificationType> */
    private function notificationsOf(User $user): array
    {
        return UserNotification::query()->where('user_id', $user->id)->get()->pluck('type')->all();
    }

    private function noteOf(int $taskId): int
    {
        return EditorialTask::findOrFail($taskId)->headnote()->sole()->id;
    }
}

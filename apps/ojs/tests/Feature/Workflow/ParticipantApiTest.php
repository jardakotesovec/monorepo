<?php

namespace Tests\Feature\Workflow;

use Laravel\Sanctum\Sanctum;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Participants\AssignAutomatically;
use Pkp\Core\Actions\Submissions\MoveToStage;
use Pkp\Core\Actions\Tasks\CreateTask;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\AutomaticAssignment;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Tasks\TaskInput;
use Tests\ReadsSentMail;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class ParticipantApiTest extends TestCase
{
    use ReadsSentMail, RefreshDatabase;

    private Submission $submission;

    private User $manager;

    private User $editor;

    private StageAssignment $editorAssignment;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->submission = Submission::factory()->create(['stage_id' => WorkflowStage::Review]);
        $this->manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->editor = User::factory()->create()->fresh();
        $this->editorAssignment = $this->assign($this->editor, $this->submission, Role::SectionEditor);
        $this->url = "/api/v2/journals/{$this->submission->context->path}/submissions/{$this->submission->id}";
        Sanctum::actingAs($this->editor);
    }

    public function test_the_list_says_who_works_there_and_what_can_be_changed(): void
    {
        $assistant = User::factory()->create()->fresh();
        $this->assign($assistant, $this->submission, Role::Assistant);
        $assistant->memberships()->update(['date_end' => now()->subDay()]);
        $this->assign($this->userWithRole(Role::Reader, $this->submission->context), $this->submission, Role::Manager);

        $response = $this->getJson("$this->url/participants")->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.can', ['changeRecommendOnly' => false, 'changeMetadataAccess' => false, 'impersonate' => false, 'delete' => false])
            ->assertJsonPath('data.0.recommendOnly', false)
            ->assertJsonPath('data.0.initials', $this->editor->initials())
            ->assertJsonPath('data.0.isActive', true)
            ->assertJsonPath('data.0.stages', ['submission', 'review', 'copyediting', 'production'])
            ->assertJsonPath('data.1.can', ['changeRecommendOnly' => false, 'changeMetadataAccess' => true, 'impersonate' => false, 'delete' => true])
            ->assertJsonPath('data.1.recommendOnly', null)
            ->assertJsonPath('data.1.isActive', false)
            ->assertJsonPath('data.2.can.delete', false)
            ->assertJsonPath('meta.can', ['create' => true, 'discuss' => true, 'limitDecisions' => true]);
        $this->assertContains($this->editorAssignment->user_group_id, $response->json('meta.userGroups.*.id'));
        $this->assertNotContains('reader', $response->json('meta.userGroups.*.role'));
        $this->assertSame([true], array_values(array_unique(array_map(
            fn (array $group) => ($group['canChangeMetadata'] === null) === ($group['role'] === 'manager'),
            $response->json('meta.userGroups'),
        ))));

        $this->as($this->manager)->getJson("$this->url/participants")->assertJsonPath('data.0.can.delete', true)->assertJsonPath('data.0.can.impersonate', true)->assertJsonPath('data.2.can.delete', true);
    }

    public function test_an_editor_assigns_somebody_and_writes_to_them(): void
    {
        $user = User::factory()->create(['email' => 'assistant@example.org'])->fresh();
        $group = $this->giveRole($user, Role::Assistant, $this->submission->context);

        $this->postJson("$this->url/participants", [
            'userGroupId' => $group->id,
            'userId' => $user->id,
            'canChangeMetadata' => true,
            'message' => ['title' => 'Please copyedit', 'text' => '<p>Dear {$recipientName}</p>'],
        ])->assertCreated()
            ->assertJsonPath('data.userId', $user->id)
            ->assertJsonPath('data.canChangeMetadata', true)
            ->assertJsonPath('data.recommendOnly', null);

        $this->assertSame('Please copyedit', $this->sentMail('assistant@example.org')->sole()->getSubject());
        $task = EditorialTask::sole();
        $this->assertSame(WorkflowStage::Review, $task->stage_id);
        $this->assertEqualsCanonicalizing([$this->editor->id, $user->id], $task->participants()->pluck('user_id')->all());
        $this->assertSame([SubmissionLogEvent::ParticipantAdded], $this->submission->eventLog()->get()->pluck('event_type')->all());

        $this->postJson("$this->url/participants", ['userGroupId' => $group->id, 'userId' => $user->id])->assertUnprocessable()->assertJsonValidationErrors('userId');
        $this->assertCount(1, $this->submission->stageAssignments()->where('user_id', $user->id)->get());
    }

    public function test_a_request_stays_until_the_work_is_done(): void
    {
        $journal = $this->submission->context;
        $this->submission->update(['stage_id' => WorkflowStage::Copyediting]);
        [$copyeditor, $layoutEditor] = User::factory()->count(2)->create()->map->fresh();
        $group = $this->giveRole($copyeditor, Role::Assistant, $journal);
        $layoutEditor->memberships()->create(['user_group_id' => $group->id, 'date_start' => now()]);
        $template = fn (string $key) => EditorialTaskTemplate::query()->create([
            'context_id' => $journal->id, 'stage_id' => WorkflowStage::Copyediting, 'type' => EditorialTaskType::Discussion, 'key' => $key, 'include' => false,
        ])->id;
        $assign = fn (User $user, ?string $key) => $this->postJson("$this->url/participants", [
            'userGroupId' => $group->id, 'userId' => $user->id,
            'message' => ['title' => 'Request', 'text' => '<p>Please</p>', ...$key ? ['templateId' => $template($key)] : []],
        ])->assertCreated();
        $requests = fn (User $user) => UserNotification::query()->whereBelongsTo($user)->pluck('type')
            ->reject(fn (NotificationType $type) => $type === NotificationType::NewTask)->values()->all();

        $assign($copyeditor, 'COPYEDIT_REQUEST');
        $assign($layoutEditor, 'LAYOUT_REQUEST');
        $this->assertSame([NotificationType::CopyeditAssignment], $requests($copyeditor));
        $this->assertSame([NotificationType::LayoutAssignment], $requests($layoutEditor));

        app(MoveToStage::class)->handle($this->submission, WorkflowStage::Production);
        $this->assertSame([], $requests($copyeditor));
        $this->assertSame([NotificationType::LayoutAssignment], $requests($layoutEditor));

        app(CreateTask::class)->handle($this->submission, WorkflowStage::Production, new TaskInput(
            title: 'Done', text: '<p>Done</p>', participantIds: [$this->editor->id, $layoutEditor->id], templateId: $template('LAYOUT_COMPLETE'),
        ), $layoutEditor);
        $this->assertSame([], $requests($layoutEditor));

        $foreign = EditorialTaskTemplate::query()->create(['context_id' => Submission::factory()->create()->context_id, 'stage_id' => WorkflowStage::Review, 'type' => EditorialTaskType::Discussion, 'include' => false]);
        $this->postJson("$this->url/participants", ['userGroupId' => $group->id, 'userId' => $copyeditor->id, 'message' => ['title' => 'a', 'text' => 'b', 'templateId' => $foreign->id]])
            ->assertUnprocessable()->assertJsonValidationErrors('message.templateId');
    }

    public function test_only_people_with_the_role_can_be_assigned(): void
    {
        $journal = $this->submission->context;
        $reviewer = User::factory()->create()->fresh();
        $reviewers = $this->giveRole($reviewer, Role::Reviewer, $journal);
        $assistants = $this->giveRole(User::factory()->create(), Role::Assistant, $journal);
        $foreign = $this->giveRole($reviewer, Role::Assistant, Submission::factory()->create()->context);
        $disabled = User::factory()->create(['disabled' => true])->fresh();
        $disabled->memberships()->create(['user_group_id' => $assistants->id, 'date_start' => now()]);

        $post = fn (array $body) => $this->postJson("$this->url/participants", $body)->assertUnprocessable();
        $post([])->assertJsonValidationErrors(['userGroupId', 'userId']);
        $post(['userGroupId' => $reviewers->id, 'userId' => $reviewer->id])->assertJsonValidationErrors('userGroupId');
        $post(['userGroupId' => $foreign->id, 'userId' => $reviewer->id])->assertJsonValidationErrors('userGroupId');
        $post(['userGroupId' => $assistants->id, 'userId' => $reviewer->id])->assertJsonValidationErrors('userId');
        $post(['userGroupId' => $assistants->id, 'userId' => $disabled->id])->assertJsonValidationErrors('userId');
        $post(['userGroupId' => $assistants->id, 'userId' => $reviewer->id, 'message' => []])->assertJsonValidationErrors(['message.title', 'message.text']);
    }

    public function test_an_editor_who_can_only_recommend_gives_nobody_more_power(): void
    {
        $this->editorAssignment->update(['recommend_only' => true]);
        $other = $this->assign($this->userWithRole(Role::Reader, $this->submission->context), $this->submission, Role::SectionEditor);
        $assistant = $this->assign($this->userWithRole(Role::Reader, $this->submission->context), $this->submission, Role::Assistant);
        $another = User::factory()->create()->fresh();
        $group = $this->giveRole($another, Role::SectionEditor, $this->submission->context, ['recommend_only' => true]);
        $this->editor->memberships()->create(['user_group_id' => $group->id, 'date_start' => now()]);
        app(AccessResolver::class)->forget();

        $this->getJson("$this->url/participants")->assertJsonPath('meta.can.limitDecisions', false);
        $this->patchJson("$this->url/participants/{$this->editorAssignment->id}", ['recommendOnly' => false])->assertForbidden();
        $this->patchJson("$this->url/participants/$other->id", ['canChangeMetadata' => true])->assertForbidden();
        $this->deleteJson("$this->url/participants/$other->id")->assertForbidden();
        $this->patchJson("$this->url/participants/$assistant->id", ['canChangeMetadata' => true])->assertOk()->assertJsonPath('data.canChangeMetadata', true);

        $this->postJson("$this->url/participants", ['userGroupId' => $group->id, 'userId' => $another->id, 'recommendOnly' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('recommendOnly');
        $this->postJson("$this->url/participants", ['userGroupId' => $group->id, 'userId' => $this->editor->id])
            ->assertUnprocessable()->assertJsonValidationErrors('userId');
        $this->postJson("$this->url/participants", ['userGroupId' => $group->id, 'userId' => $another->id])->assertCreated()->assertJsonPath('data.recommendOnly', true);
    }

    public function test_the_limit_holds_for_a_manager_too(): void
    {
        $limited = $this->userWithRole(Role::Manager, $this->submission->context);
        $own = $this->assign($limited, $this->submission, Role::Manager, ['recommend_only' => true]);
        $this->as($limited);

        $this->assertSame(['recommendRevisions', 'recommendResubmission', 'recommendAccept', 'recommendDecline'], $this->getJson("$this->url/possibleDecisions")->assertOk()->json('data.*.type'));
        $this->getJson("$this->url/participants")->assertJsonPath('data.0.can.changeRecommendOnly', false)->assertJsonPath('data.0.can.changeMetadataAccess', true);
        $this->patchJson("$this->url/participants/$own->id", ['recommendOnly' => false])->assertUnprocessable();

        $this->as($this->manager)->patchJson("$this->url/participants/$own->id", ['recommendOnly' => false])->assertOk();
        app(AccessResolver::class)->forget();
        $this->as($limited)->getJson("$this->url/possibleDecisions")->assertJsonFragment(['type' => 'accept']);
    }

    public function test_what_a_participant_may_do_can_be_changed(): void
    {
        $this->as($this->manager)->patchJson("$this->url/participants/{$this->editorAssignment->id}", ['recommendOnly' => true, 'canChangeMetadata' => false])
            ->assertOk()->assertJsonPath('data.recommendOnly', true)->assertJsonPath('data.canChangeMetadata', false);
        $this->patchJson("$this->url/participants/{$this->editorAssignment->id}", ['recommendOnly' => true])->assertOk();
        $entry = $this->submission->eventLog()->sole();
        $this->assertSame([SubmissionLogEvent::ParticipantChanged, $this->manager->id, $this->editor->username], [$entry->event_type, $entry->user_id, $entry->username]);

        $assistant = $this->assign($this->userWithRole(Role::Reader, $this->submission->context), $this->submission, Role::Assistant);
        $this->patchJson("$this->url/participants/$assistant->id", ['recommendOnly' => true])->assertUnprocessable()->assertJsonValidationErrors('recommendOnly');

        $foreign = $this->assign(User::factory()->create(), Submission::factory()->create(['context_id' => $this->submission->context_id]), Role::Assistant);
        $this->patchJson("$this->url/participants/$foreign->id", [])->assertNotFound();
        $this->deleteJson("$this->url/participants/$foreign->id")->assertNotFound();
    }

    public function test_whoever_is_removed_leaves_the_discussions(): void
    {
        $user = User::factory()->create()->fresh();
        $participant = $this->assign($user, $this->submission, Role::Assistant);
        $task = $this->postJson("$this->url/tasks", ['stage' => 'review', 'type' => 'discussion', 'title' => 'a', 'text' => '<p>b</p>', 'participantIds' => [$this->editor->id, $user->id]])->assertCreated()->json('data.id');
        $this->assertSame(1, UserNotification::where('user_id', $user->id)->count());

        $this->deleteJson("$this->url/participants/$participant->id")->assertNoContent();

        $this->assertSame([$this->editor->id], EditorialTask::findOrFail($task)->participants()->pluck('user_id')->all());
        $this->assertSame(0, UserNotification::where('user_id', $user->id)->count());
        $this->assertSame([SubmissionLogEvent::ParticipantRemoved], $this->submission->eventLog()->get()->pluck('event_type')->all());
        app(AccessResolver::class)->forget();
        $this->as($user)->getJson("$this->url/tasks/$task")->assertForbidden();
    }

    public function test_somebody_with_another_role_stays_in_the_discussions(): void
    {
        $user = User::factory()->create()->fresh();
        $this->assign($user, $this->submission, Role::Author);
        $this->assign(User::factory()->create()->fresh(), $this->submission, Role::Author);
        $participant = $this->assign($user, $this->submission, Role::Assistant);
        $task = $this->postJson("$this->url/tasks", ['stage' => 'review', 'type' => 'discussion', 'title' => 'a', 'text' => '<p>b</p>', 'participantIds' => [$this->editor->id, $user->id]])->json('data.id');

        $this->deleteJson("$this->url/participants/$participant->id")->assertNoContent();
        $this->assertSame(2, EditorialTask::findOrFail($task)->participants()->count());
    }

    public function test_an_author_remains_and_a_missing_editor_is_asked_for(): void
    {
        $author = $this->assign(User::factory()->create()->fresh(), $this->submission, Role::Author);
        Sanctum::actingAs($this->manager);

        $this->deleteJson("$this->url/participants/$author->id")->assertConflict()->assertJsonPath('code', 'last_author');
        $second = $this->assign(User::factory()->create()->fresh(), $this->submission, Role::Author);
        $this->deleteJson("$this->url/participants/$author->id")->assertNoContent();
        $this->deleteJson("$this->url/participants/$second->id")->assertConflict();

        $asked = fn () => UserNotification::where('user_id', $this->manager->id)->where('type', NotificationType::EditorAssignmentRequired)->exists();
        $this->assertFalse($asked());
        $this->deleteJson("$this->url/participants/{$this->editorAssignment->id}")->assertNoContent();
        $this->assertTrue($asked());

        $this->postJson("$this->url/participants", ['userGroupId' => $this->editorAssignment->user_group_id, 'userId' => $this->editor->id])->assertCreated();
        $this->assertFalse($asked());
    }

    public function test_the_candidates_of_a_role(): void
    {
        $journal = $this->submission->context;
        $group = $this->giveRole($anna = User::factory()->create(['given_name' => ['en' => 'Anna']])->fresh(), Role::Assistant, $journal);
        $berta = User::factory()->create(['given_name' => ['en' => 'Berta'], 'email' => 'secret@example.org'])->fresh();
        $berta->memberships()->create(['user_group_id' => $group->id, 'date_start' => now()]);
        foreach (['', ''] as $progress) {
            StageAssignment::create(['submission_id' => Submission::factory()->create(['context_id' => $journal->id, 'submission_progress' => $progress])->id, 'user_id' => $berta->id, 'user_group_id' => $group->id, 'date_assigned' => now()]);
        }
        $berta->patch(['interests' => ['Moss', 'Ferns']])->save();
        ReviewAssignment::factory()->create(['submission_id' => ($other = Submission::factory()->create(['context_id' => $journal->id]))->id, 'review_round_id' => ReviewRound::factory()->create(['submission_id' => $other->id])->id, 'reviewer_id' => $berta->id]);
        $this->review($anna, ReviewMethod::DoubleAnonymous);
        $this->review($berta, ReviewMethod::Anonymous);
        $list = fn (string $query = '') => $this->getJson("$this->url/participantCandidates?userGroupId=$group->id$query")->assertOk();

        $list()->assertJsonPath('data.*.id', [$anna->id, $berta->id])
            ->assertJsonPath('data.*.activeAssignments', [0, 3])
            ->assertJsonPath('data.1.interests', ['Moss', 'Ferns'])
            ->assertJsonPath('data.*.reviewsAnonymously', [true, false])
            ->assertJsonMissingPath('data.0.email');
        $list('&search=bert')->assertJsonPath('data.*.id', [$berta->id]);
        // An address is found by those who may see it.
        $list('&search=secret@example')->assertJsonCount(0, 'data');
        $this->as($this->manager);
        $list('&search=secret@example')->assertJsonCount(1, 'data');

        $this->getJson("$this->url/participantCandidates")->assertUnprocessable();
        $this->getJson("$this->url/participantCandidates?userGroupId=".UserGroup::factory()->create()->id)->assertUnprocessable();
    }

    public function test_an_editor_who_is_the_author_does_not_learn_who_reviews(): void
    {
        $this->assign($this->editor, $this->submission, Role::Author);
        $group = $this->giveRole($user = User::factory()->create()->fresh(), Role::Assistant, $this->submission->context);
        $this->review($user, ReviewMethod::DoubleAnonymous);

        $this->getJson("$this->url/participantCandidates?userGroupId=$group->id")->assertOk()->assertJsonPath('data.0.reviewsAnonymously', null);
    }

    public function test_assistants_only_look_and_authors_and_reviewers_do_not(): void
    {
        $assistant = $this->assign($this->userWithRole(Role::Reader, $this->submission->context), $this->submission, Role::Assistant);
        $this->as($assistant->user)->getJson("$this->url/participants")->assertOk()->assertJsonPath('meta.userGroups', null)->assertJsonPath('data.0.can.delete', false);
        $this->postJson("$this->url/participants", [])->assertForbidden();
        $this->getJson("$this->url/participantCandidates?userGroupId=1")->assertForbidden();
        $this->deleteJson("$this->url/participants/{$this->editorAssignment->id}")->assertForbidden();

        $author = $this->assign(User::factory()->create()->fresh(), $this->submission, Role::Author)->user;
        $reviewer = $this->userWithRole(Role::Reviewer, $this->submission->context);
        $this->review($reviewer, ReviewMethod::Open);
        foreach ([$author, $reviewer, $this->userWithRole(Role::SectionEditor, $this->submission->context)] as $user) {
            $this->as($user)->getJson("$this->url/participants")->assertForbidden();
        }
    }

    public function test_the_list_needs_few_queries(): void
    {
        $count = function (int $more) {
            foreach (range(1, $more) as $i) {
                $this->assign(User::factory()->create()->fresh(), $this->submission, Role::Assistant);
            }

            return count($this->queriesOf(fn () => $this->getJson("$this->url/participants")->assertOk()));
        };

        $count(1);
        $this->assertSame($count(1), $count(4));
    }

    public function test_new_submissions_go_to_the_editors_of_their_section(): void
    {
        $submission = Submission::factory()->create(['context_id' => $this->submission->context_id]);
        $section = Section::factory()->create(['journal_id' => $submission->context_id]);
        $submission->currentPublication->update(['section_id' => $section->id]);
        $groups = [];
        foreach (['one', 'two', 'ended'] as $name) {
            $user = User::factory()->create(['email' => "$name@example.org"])->fresh();
            $groups[$name] = $this->giveRole($user, Role::SectionEditor, $submission->context, ['recommend_only' => $name === 'two']);
            AutomaticAssignment::create(['context_id' => $submission->context_id, 'assoc_type' => $section->getMorphClass(), 'assoc_id' => $section->id, 'user_id' => $user->id, 'user_group_id' => $groups[$name]->id]);
        }
        User::firstWhere('email', 'ended@example.org')->memberships()->update(['date_end' => now()->subDay()]);

        app(AssignAutomatically::class)->handle($submission);
        app(AssignAutomatically::class)->handle($submission);

        $this->assertEquals(
            [$groups['one']->id => false, $groups['two']->id => true],
            $submission->stageAssignments()->pluck('recommend_only', 'user_group_id')->all(),
        );
        $this->assertCount(0, $this->sentMail('ended@example.org'));
        $this->assertNotCount(0, $this->sentMail('one@example.org'));
        $this->assertFalse(UserNotification::where('type', NotificationType::EditorAssignmentRequired)->exists());
    }

    public function test_managers_are_asked_for_an_editor_if_the_section_has_none(): void
    {
        app(AssignAutomatically::class)->handle(Submission::factory()->create(['context_id' => $this->submission->context_id]));

        $this->assertCount(1, $this->sentMail($this->manager->email));
        $this->assertSame([$this->manager->id], UserNotification::where('type', NotificationType::EditorAssignmentRequired)->pluck('user_id')->all());
    }

    private function as(User $user): self
    {
        Sanctum::actingAs($user);

        return $this;
    }

    private function review(User $user, ReviewMethod $method): void
    {
        $round = ReviewRound::query()->first() ?? ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 1]);
        ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'submission_id' => $this->submission->id, 'reviewer_id' => $user->id, 'review_method' => $method, 'date_confirmed' => now()]);
        app(AccessResolver::class)->forget();
    }
}

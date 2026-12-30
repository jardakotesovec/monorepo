<?php

namespace Tests\Feature\Access;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\PermissionMatrix;
use Pkp\Core\Access\SubmissionAccess;
use Pkp\Core\Access\SubmissionPermission as P;
use Pkp\Core\Decisions\DecisionOptions;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage as Stage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SubmissionAccessTest extends TestCase
{
    use RefreshDatabase;

    private Submission $submission;

    protected function setUp(): void
    {
        parent::setUp();
        $this->submission = Submission::factory()->create();
    }

    public function test_managers_work_on_every_submission_of_their_journal_only(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $elsewhere = $this->userWithRole(Role::Manager, Journal::factory()->create());

        $this->assertTrue($manager->accessTo($this->submission)->has(P::Decide, Stage::Submission));
        $this->assertTrue($manager->accessTo($this->submission)->has(P::Publish, Stage::Done));
        $this->assertTrue($elsewhere->accessTo($this->submission)->isNone());
    }

    public function test_site_administrators_have_every_permission(): void
    {
        $admin = $this->userWithRole(Role::SiteAdmin, null);

        foreach (P::cases() as $permission) {
            // They decide, so they have nobody to recommend it to.
            $this->assertSame($permission !== P::Recommend, $admin->accessTo($this->submission)->has($permission), $permission->name);
        }
    }

    public function test_an_editor_without_an_assignment_has_no_access(): void
    {
        $this->assertTrue($this->userWithRole(Role::SectionEditor, $this->submission->context)->accessTo($this->submission)->isNone());
    }

    public function test_an_assignment_counts_only_in_the_stages_of_the_role(): void
    {
        $copyeditor = User::factory()->create();
        $this->assign($copyeditor, $this->submission, Role::Assistant, stages: [Stage::Copyediting]);

        $access = $copyeditor->accessTo($this->submission);

        $this->assertSame([Stage::Copyediting], $access->stagesWith(P::ManageFiles));
        $this->assertFalse($access->has(P::ManageReviews, Stage::Review));
        $this->assertFalse($access->has(P::Decide));
    }

    public function test_whoever_works_in_production_keeps_the_finished_submission(): void
    {
        $layoutEditor = User::factory()->create();
        $this->assign($layoutEditor, $this->submission, Role::Assistant, stages: [Stage::Production]);

        $this->assertTrue($layoutEditor->accessTo($this->submission)->has(P::ManageGalleys, Stage::Done));
    }

    public function test_an_assignment_ends_with_the_role(): void
    {
        $editor = User::factory()->create();
        $this->assign($editor, $this->submission, Role::SectionEditor);
        $this->assertTrue($editor->accessTo($this->submission)->has(P::Decide));

        $editor->memberships()->update(['date_end' => now()->subMinute()]);
        app(AccessResolver::class)->forget();

        $this->assertTrue($editor->accessTo($this->submission)->isNone());
    }

    public function test_a_recommending_editor_does_not_decide(): void
    {
        $editor = User::factory()->create();
        $this->assign($editor, $this->submission, Role::SectionEditor, ['recommend_only' => true]);

        $this->assertFalse($editor->accessTo($this->submission)->has(P::Decide));
        $this->assertFalse($editor->accessTo($this->submission)->has(P::Publish));
        $this->assertTrue($editor->accessTo($this->submission)->has(P::Recommend));
    }

    public function test_who_decides_does_not_recommend(): void
    {
        $editor = User::factory()->create();
        $this->assign($editor, $this->submission, Role::SectionEditor);

        foreach ([$editor, $this->userWithRole(Role::Manager, $this->submission->context), $this->userWithRole(Role::SiteAdmin, null)] as $user) {
            $this->assertTrue($user->accessTo($this->submission)->has(P::Decide));
            $this->assertFalse($user->accessTo($this->submission)->has(P::Recommend));
        }
    }

    public function test_the_limit_of_one_assignment_does_not_hold_for_another(): void
    {
        $editor = User::factory()->create();
        $this->assign($editor, $this->submission, Role::SectionEditor, ['recommend_only' => true]);
        $this->assign($editor, $this->submission, Role::SectionEditor);
        $this->submission->update(['stage_id' => Stage::Review]);

        $this->assertTrue($editor->accessTo($this->submission)->has(P::Decide));
        $this->assertContains(DecisionType::Accept, DecisionOptions::allowed($editor, $this->submission));
        $this->assertNotContains(DecisionType::RecommendAccept, DecisionOptions::allowed($editor, $this->submission));
    }

    public function test_a_manager_who_only_recommends_does_not_decide(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->assign($manager, $this->submission, Role::SectionEditor, ['recommend_only' => true]);

        $this->assertFalse($manager->accessTo($this->submission)->has(P::Decide));
        $this->assertFalse($manager->accessTo($this->submission)->has(P::Publish));
        $this->assertTrue($manager->accessTo($this->submission)->has(P::Recommend));
    }

    public function test_metadata_needs_the_permission_on_the_assignment(): void
    {
        [$with, $without] = User::factory()->count(2)->create();
        $this->assign($with, $this->submission, Role::Author, ['can_change_metadata' => true]);
        $this->assign($without, $this->submission, Role::Author);

        $this->assertTrue($with->accessTo($this->submission)->has(P::EditMetadata));
        $this->assertFalse($without->accessTo($this->submission)->has(P::EditMetadata));
    }

    public function test_a_manager_does_not_handle_the_review_of_their_own_submission(): void
    {
        $manager = $this->userWithRole(Role::Manager, $this->submission->context);
        $this->assign($manager, $this->submission, Role::Author);

        $access = $manager->accessTo($this->submission);

        foreach ([P::Decide, P::ManageReviews, P::EditReviews, P::ViewReviewerIdentity, P::ManageDiscussions] as $permission) {
            $this->assertFalse($access->has($permission), $permission->name);
        }
        $this->assertTrue($access->has(P::ManageParticipants), 'they can still hand it over to somebody else');
    }

    /** @return iterable<string, array{ReviewMethod, bool}> */
    public static function reviewMethods(): iterable
    {
        yield 'anonymous' => [ReviewMethod::Anonymous, true];
        yield 'double anonymous' => [ReviewMethod::DoubleAnonymous, false];
        yield 'open' => [ReviewMethod::Open, true];
    }

    #[DataProvider('reviewMethods')]
    public function test_what_a_reviewer_sees(ReviewMethod $method, bool $seesAuthors): void
    {
        $access = $this->reviewer(['review_method' => $method])->accessTo($this->submission);

        $this->assertTrue($access->has(P::View, Stage::Review));
        $this->assertSame($seesAuthors, $access->has(P::ViewAuthorIdentity));
        $this->assertFalse($access->has(P::ViewReviewerIdentity));
        $this->assertFalse($access->isEditorial());
    }

    public function test_a_declined_or_cancelled_review_gives_no_access(): void
    {
        $this->assertTrue($this->reviewer(['declined' => true])->accessTo($this->submission)->isNone());
        $this->assertTrue($this->reviewer(['cancelled' => true])->accessTo($this->submission)->isNone());
    }

    public function test_a_manager_who_reviews_anonymously_does_not_see_the_authors_or_decide(): void
    {
        $manager = $this->reviewer([]);
        $this->giveRole($manager, Role::Manager, $this->submission->context);

        $this->assertFalse($manager->accessTo($this->submission)->has(P::ViewAuthorIdentity));
        $this->assertFalse($manager->accessTo($this->submission)->has(P::Decide));
        $this->assertFalse($manager->accessTo($this->submission)->has(P::ManageDiscussions));
    }

    /** @return iterable<string, array{Role}> */
    public static function editorialRoles(): iterable
    {
        yield 'manager' => [Role::Manager];
        yield 'section editor' => [Role::SectionEditor];
        yield 'assistant' => [Role::Assistant];
    }

    #[DataProvider('editorialRoles')]
    public function test_being_assigned_does_not_show_the_authors_to_an_anonymous_reviewer(Role $role): void
    {
        $user = $this->reviewer(['review_method' => ReviewMethod::DoubleAnonymous]);
        $this->assign($user, $this->submission, $role, ['can_change_metadata' => true]);

        $access = $user->accessTo($this->submission);

        foreach (PermissionMatrix::WITHHELD_FROM_ANONYMOUS_REVIEWER as $permission) {
            $this->assertFalse($access->has($permission), $permission->name);
        }
        $this->assertTrue($access->has(P::ViewWorkflow), 'they still work on it');
        $this->assertSame($role !== Role::Assistant, $access->has(P::Decide));
    }

    #[DataProvider('editorialRoles')]
    public function test_who_is_assigned_and_does_not_review_it_knows_everybody(Role $role): void
    {
        $this->assign($user = User::factory()->create(), $this->submission, $role);

        $this->assertTrue($user->accessTo($this->submission)->has(P::ViewAuthorIdentity));
        $this->assertTrue($user->accessTo($this->submission)->has(P::ViewReviewerIdentity));
    }

    public function test_an_assigned_editor_whose_review_does_not_hide_the_authors_sees_them(): void
    {
        $user = $this->reviewer(['review_method' => ReviewMethod::Anonymous]);
        $this->assign($user, $this->submission, Role::SectionEditor, ['can_change_metadata' => true]);

        foreach ([P::ViewAuthorIdentity, P::EditMetadata, P::ManageFiles] as $permission) {
            $this->assertTrue($user->accessTo($this->submission)->has($permission), $permission->name);
        }
    }

    public function test_a_list_is_resolved_with_a_fixed_number_of_queries(): void
    {
        $editor = $this->userWithRole(Role::SectionEditor, $this->submission->context);
        $submissions = Submission::factory()->count(5)->for($this->submission->context)->create();
        $submissions->each(fn (Submission $submission) => $this->assign($editor, $submission, Role::SectionEditor));

        DB::enableQueryLog();
        app(AccessResolver::class)->preload($editor, $submissions);
        $submissions->each(fn (Submission $submission) => $this->assertInstanceOf(SubmissionAccess::class, $editor->accessTo($submission)));

        // memberships and their groups; assignments, the stages of the groups; reviews
        $this->assertCount(5, DB::getQueryLog());
    }

    /** @param array<string, mixed> $review */
    private function reviewer(array $review): User
    {
        $user = $this->userWithRole(Role::Reviewer, $this->submission->context);
        ReviewAssignment::factory()->create([
            'review_round_id' => $this->submission->reviewRounds()->firstOrCreate(['stage_id' => Stage::Review, 'round' => 1]),
            'reviewer_id' => $user->id,
            ...$review,
        ]);

        return $user;
    }
}

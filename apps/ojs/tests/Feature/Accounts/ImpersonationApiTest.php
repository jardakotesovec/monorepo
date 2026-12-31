<?php

namespace Tests\Feature\Accounts;

use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class ImpersonationApiTest extends TestCase
{
    use AccountHelpers, ReadsAuditLog, RefreshDatabase;

    private Journal $journal;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics']);
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->withHeader('Referer', 'http://localhost');
        $this->collectAuditLog();
    }

    public function test_working_as_another_user_and_going_back(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $this->signIn($this->manager);

        $this->postJson($this->url($user))->assertOk()->assertJsonPath('data.url', url('physics/dashboard/mySubmissions'));
        $this->assertAudited(AuditEvent::ImpersonationStarted, ['userId' => $this->manager->id, 'targetUserId' => $user->id]);
        $this->nextRequest()->getJson('/api/v2/journals/physics/me')->assertOk()
            ->assertJsonPath('data.id', $user->id)->assertJsonPath('data.impersonator.id', $this->manager->id)->assertJsonPath('data.impersonator.initials', $this->manager->initials());

        $this->nextRequest()->deleteJson('/api/v2/journals/physics/me/impersonation')->assertNoContent();
        $this->assertAudited(AuditEvent::ImpersonationEnded, ['userId' => $this->manager->id, 'targetUserId' => $user->id]);
        $this->nextRequest()->getJson('/api/v2/journals/physics/me')->assertJsonPath('data.id', $this->manager->id)->assertJsonPath('data.impersonator', null);
    }

    public function test_the_password_counts_again_after_going_back_but_not_before(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $me = '/api/v2/journals/physics/me';
        $this->signIn($this->manager);
        $this->getJson($me)->assertJsonPath('data.mustConfirmPassword', false);

        $this->nextRequest()->postJson($this->url($user))->assertOk();
        $this->nextRequest()->getJson($me)->assertJsonPath('data.mustConfirmPassword', true);
        $this->nextRequest()->deleteJson("$me/impersonation")->assertNoContent();
        $this->nextRequest()->getJson($me)->assertJsonPath('data.mustConfirmPassword', false);

        // The time goes on meanwhile.
        $this->nextRequest()->postJson($this->url($user))->assertOk();
        $this->travel(config('auth.password_timeout') + 1)->seconds();
        $this->nextRequest()->deleteJson("$me/impersonation")->assertNoContent();
        $this->nextRequest()->getJson($me)->assertJsonPath('data.id', $this->manager->id)->assertJsonPath('data.mustConfirmPassword', true);
    }

    public function test_it_cannot_be_started_by_a_link(): void
    {
        $this->signIn($this->manager);
        $this->getJson($this->url($this->userWithRole(Role::Author, $this->journal)))->assertMethodNotAllowed();
    }

    public function test_not_from_one_to_the_next(): void
    {
        $colleague = $this->userWithRole(Role::Manager, $this->journal);
        $user = $this->userWithRole(Role::Author, $this->journal);
        $this->signIn($this->manager);
        $this->postJson($this->url($colleague))->assertOk();

        $this->nextRequest()->postJson($this->url($user))->assertConflict();
        $this->nextRequest()->getJson('/api/v2/journals/physics/me')->assertJsonPath('data.id', $colleague->id);
    }

    public function test_never_somebody_with_more_power(): void
    {
        $admin = $this->userWithRole(Role::SiteAdmin, null);
        $this->giveRole($admin, Role::Reader, $this->journal);
        $elsewhere = $this->userWithRole(Role::Author, $this->journal);
        $this->giveRole($elsewhere, Role::Reader, Journal::factory()->create());
        $disabled = $this->userWithRole(Role::Author, $this->journal);
        $disabled->update(['disabled' => true]);
        $this->signIn($this->manager);

        foreach ([$admin, $elsewhere, $disabled, $this->manager] as $user) {
            $this->nextRequest()->postJson($this->url($user))->assertForbidden();
            $this->assertAudited(AuditEvent::ImpersonationDenied, ['userId' => $this->manager->id, 'targetUserId' => $user->id]);
        }

        $this->nextRequest()->getJson('/api/v2/journals/physics/me')->assertJsonPath('data.id', $this->manager->id);
    }

    public function test_a_manager_without_the_settings_permit_does_not_get_it_from_a_colleague(): void
    {
        $limited = $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]);
        $author = $this->userWithRole(Role::Author, $this->journal);
        $this->signIn($limited);

        $this->postJson($this->url($this->manager))->assertForbidden();
        $this->nextRequest()->postJson($this->url($author))->assertOk();
    }

    public function test_not_while_reviewing_without_knowing_the_authors(): void
    {
        $submission = Submission::factory()->create(['context_id' => $this->journal->id, 'stage_id' => WorkflowStage::Review]);
        $author = $this->userWithRole(Role::Author, $this->journal);
        $this->assign($author, $submission, Role::Author);
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $review = ReviewAssignment::factory()->for(ReviewRound::factory()->for($submission))
            ->create(['reviewer_id' => $this->manager->id, 'review_method' => ReviewMethod::DoubleAnonymous]);
        $this->signIn($this->manager);

        // The answer is the same for all, or it would tell who the author is.
        foreach ([$author, $reader] as $user) {
            $this->nextRequest()->getJson("/api/v2/journals/physics/users/$user->id")->assertJsonPath('data.can.impersonate', false);
            $this->nextRequest()->postJson($this->url($user))->assertForbidden()->assertJsonPath('detail', __('user.logInAs.reviewsAnonymously'));
        }

        $review->update(['review_method' => ReviewMethod::Anonymous]);
        app(AccessResolver::class)->forget();
        $this->nextRequest()->getJson("/api/v2/journals/physics/users/$author->id")->assertJsonPath('data.can.impersonate', true);

        $review->update(['review_method' => ReviewMethod::DoubleAnonymous]);
        $submission->update(['stage_id' => WorkflowStage::Copyediting]);
        app(AccessResolver::class)->forget();
        $this->nextRequest()->postJson($this->url($author))->assertOk();
    }

    public function test_who_may_not(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $this->signIn($this->userWithRole(Role::SectionEditor, $this->journal));

        $this->postJson($this->url($user))->assertForbidden();
    }

    public function test_a_token_has_no_session_for_it(): void
    {
        $user = $this->userWithRole(Role::Author, $this->journal);
        $token = $this->manager->createToken('script')->plainTextToken;

        $this->withHeaders(['Referer' => '', 'Authorization' => "Bearer $token"])->postJson($this->url($user))->assertForbidden();
    }

    private function url(User $user): string
    {
        return "/api/v2/journals/physics/users/$user->id/impersonate";
    }

    private function signIn(User $user): void
    {
        $this->post('/physics/login', ['username' => $user->username, 'password' => 'secret-password'])->assertRedirect();
        $this->nextRequest();
    }

    /** The user comes from the session again. */
    private function nextRequest(): self
    {
        $this->app['auth']->forgetGuards();

        return $this;
    }
}

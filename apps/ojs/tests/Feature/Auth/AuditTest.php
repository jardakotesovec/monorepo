<?php

namespace Tests\Feature\Auth;

use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class AuditTest extends TestCase
{
    use ReadsAuditLog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->collectAuditLog();
    }

    public function test_an_entry_says_who_where_and_what(): void
    {
        $journal = Journal::factory()->create();
        app(CurrentContext::class)->set($journal);
        $this->actingAs($user = User::factory()->create());

        app(Audit::class)->record(AuditEvent::RoleRemoved, ['targetUserId' => 5]);

        $this->assertAudited(AuditEvent::RoleRemoved, [
            'status' => 'success', 'userId' => $user->id, 'journalId' => $journal->id, 'ip' => '127.0.0.1', 'targetUserId' => 5,
        ]);
    }

    public function test_the_real_person_is_named_while_working_as_another(): void
    {
        [$admin, $user] = User::factory()->count(2)->create();
        app(Impersonation::class)->start($admin, $user);

        app(Audit::class)->record(AuditEvent::PasswordChanged);

        $this->assertAudited(AuditEvent::PasswordChanged, ['userId' => $admin->id, 'impersonatedUserId' => $user->id]);
    }

    public function test_a_failed_attempt_is_a_warning(): void
    {
        app(Audit::class)->record(AuditEvent::LoginFailed, ['attemptedUsername' => 'mallory']);

        $this->assertAudited(AuditEvent::LoginFailed, ['status' => 'failure', 'userId' => null, 'attemptedUsername' => 'mallory']);
        $this->assertSame('warning', AuditEvent::LoginFailed->level());
        $this->assertSame('Login failed', AuditEvent::LoginFailed->message());
    }
}

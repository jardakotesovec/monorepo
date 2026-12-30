<?php

namespace Tests\Feature\Access;

use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\ContextPermission as P;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class JournalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_manager_group_can_be_kept_out_of_the_settings(): void
    {
        $journal = Journal::factory()->create();
        $manager = $this->userWithRole(Role::Manager, $journal, ['permit_settings' => false]);

        $this->assertFalse($manager->can('manageSettings', $journal));
        $this->assertFalse($manager->can('manageUsers', $journal));
        $this->assertTrue($manager->can('manageIssues', $journal));
    }

    public function test_roles_do_not_reach_into_other_journals(): void
    {
        $manager = $this->userWithRole(Role::Manager, Journal::factory()->create());

        $this->assertFalse($manager->can('manageIssues', Journal::factory()->create()));
    }

    public function test_only_active_roles_count(): void
    {
        $journal = Journal::factory()->create();

        foreach ([['date_end' => now()->subDay()], ['date_start' => now()->addDay()]] as $dates) {
            $user = User::factory()->create();
            $this->giveRole($user, Role::Manager, $journal);
            $user->memberships()->update($dates);
            app(AccessResolver::class)->forget();

            $this->assertSame([], $user->accessIn($journal)->roles);
        }
    }

    public function test_section_editors_and_assistants(): void
    {
        $journal = Journal::factory()->create();
        $editor = $this->userWithRole(Role::SectionEditor, $journal)->accessIn($journal);
        $assistant = $this->userWithRole(Role::Assistant, $journal)->accessIn($journal);

        $this->assertTrue($editor->has(P::ViewStatistics));
        $this->assertFalse($editor->has(P::ManageIssues));
        $this->assertFalse($assistant->has(P::ViewStatistics));
        $this->assertFalse($assistant->has(P::ViewUsers));
    }
}

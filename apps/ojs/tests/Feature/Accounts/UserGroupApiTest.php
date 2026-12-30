<?php

namespace Tests\Feature\Accounts;

use Laravel\Sanctum\Sanctum;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Package;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class UserGroupApiTest extends TestCase
{
    use AccountHelpers, ReadsAuditLog, RefreshDatabase;

    private const string GROUPS = '/api/v2/journals/physics/userGroups';

    private Journal $journal;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics']);
        $this->manager = $this->userWithRole(Role::Manager, $this->journal);
        Sanctum::actingAs($this->manager);
    }

    public function test_creating_changing_and_deleting(): void
    {
        $this->collectAuditLog();
        $id = $this->postJson(self::GROUPS, [
            'name' => ['en' => 'Copyeditor'], 'role' => 'assistant', 'stages' => ['copyediting', 'production'], 'isOnMasthead' => true,
        ])->assertCreated()
            ->assertJsonPath('data.stages', ['copyediting', 'production'])
            ->assertJsonPath('data.role', 'assistant')
            ->assertJsonPath('data.isDefault', false)
            ->assertJsonPath('data.recommendOnly', false)
            ->json('data.id');
        $this->assertAudited(AuditEvent::UserGroupCreated, ['userGroupId' => $id]);

        $this->patchJson(self::GROUPS."/$id", ['name' => ['fr_CA' => 'Réviseur'], 'stages' => ['production', 'review']])->assertOk()
            ->assertJsonPath('data.name.en', 'Copyeditor')->assertJsonPath('data.stages', ['review', 'production'])->assertJsonPath('data.isOnMasthead', true);
        $this->assertAudited(AuditEvent::UserGroupStageRemoved, ['userGroupId' => $id, 'stage' => 'Copyediting']);

        // Without stages they stay, with an empty list they go.
        $this->patchJson(self::GROUPS."/$id", ['isOnMasthead' => false])->assertJsonPath('data.stages', ['review', 'production']);
        $this->patchJson(self::GROUPS."/$id", ['stages' => []])->assertOk()->assertJsonPath('data.stages', []);
        $this->deleteJson(self::GROUPS."/$id")->assertNoContent();
        $this->getJson(self::GROUPS."/$id")->assertNotFound();
    }

    public function test_an_upgrade_gives_the_first_role_of_managers_the_stages(): void
    {
        $groups = array_map(
            fn (string $key) => UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => Role::Manager, 'name_locale_key' => "default.groups.name.$key"]),
            ['manager' => 'manager', 'productionEditor' => 'productionEditor'],
        );
        $groups['manager']->stages()->delete();
        $groups['productionEditor']->stages()->delete();

        $migration = require Package::path('database/migrations/2026_02_07_000701_give_managers_the_stages.php');
        $migration->up();
        $migration->up();

        $this->assertEqualsCanonicalizing(WorkflowStage::configurable(), $groups['manager']->stages()->pluck('stage_id')->all());
        $this->assertFalse($groups['productionEditor']->stages()->exists());
    }

    public function test_what_a_role_cannot_have(): void
    {
        $name = ['name' => ['en' => 'New']];
        $refused = [
            ['role' => 'siteAdmin'],
            ['role' => 'emperor'],
            ['role' => 'manager', 'permitSelfRegistration' => true],
            ['role' => 'sectionEditor', 'permitSelfRegistration' => true],
            ['role' => 'sectionEditor', 'permitSettings' => true],
            ['role' => 'manager', 'permitMetadataEdit' => false],
            ['role' => 'author', 'recommendOnly' => true],
            ['role' => 'reviewer', 'stages' => ['production']],
            ['role' => 'reader', 'stages' => ['submission']],
            ['role' => 'assistant', 'stages' => ['done']],
        ];

        foreach ($refused as $input) {
            $this->postJson(self::GROUPS, [...$name, ...$input])->assertUnprocessable();
        }

        $this->postJson(self::GROUPS, ['role' => 'author'])->assertUnprocessable()->assertJsonStructure(['errors' => ['name']]);

        $author = $this->group(Role::Author);
        foreach ([['role' => 'manager'], ['roleId' => 16], ['role_id' => 16], ['permitSettings' => true], ['isDefault' => false], ['contextId' => 1]] as $input) {
            $this->patchJson(self::GROUPS."/$author->id", $input)->assertUnprocessable();
        }
        $this->assertSame(Role::Author, $author->fresh()->role_id);
    }

    public function test_metadata_permission_reaches_those_who_work_already(): void
    {
        $submission = Submission::factory()->create(['context_id' => $this->journal->id]);
        $assignment = $this->assign(User::factory()->create(), $submission, Role::Author, ['can_change_metadata' => false]);
        $group = self::GROUPS."/$assignment->user_group_id";

        $this->patchJson($group, ['permitMetadataEdit' => true])->assertOk();
        $this->assertTrue($assignment->fresh()->can_change_metadata);

        // A decision for one person stays when something else is changed.
        $assignment->refresh()->update(['can_change_metadata' => false]);
        $this->patchJson($group, ['permitMetadataEdit' => true, 'isOnMasthead' => true])->assertOk();
        $this->assertFalse($assignment->fresh()->can_change_metadata);
    }

    public function test_the_stage_after_production_is_left_alone(): void
    {
        $group = $this->group(Role::Assistant);
        $group->stages()->createMany([
            ['context_id' => $this->journal->id, 'stage_id' => WorkflowStage::Production],
            ['context_id' => $this->journal->id, 'stage_id' => WorkflowStage::Done],
        ]);

        $this->patchJson(self::GROUPS."/$group->id", ['stages' => ['production', 'review']])->assertOk()->assertJsonPath('data.stages', ['review', 'production']);
        $this->assertSame(3, $group->stages()->count());
    }

    public function test_a_role_with_a_history_stays(): void
    {
        $default = $this->group(Role::Reader, ['is_default' => true]);
        $former = User::factory()->create();
        $used = $this->giveRole($former, Role::Reader, $this->journal);
        $former->memberships()->update(['date_end' => now()->subYear()]);

        $this->deleteJson(self::GROUPS."/$default->id")->assertConflict();
        $this->deleteJson(self::GROUPS."/$used->id")->assertConflict();
        $this->assertModelExists($default);
        $this->assertModelExists($used);
    }

    public function test_nobody_takes_the_settings_from_themselves(): void
    {
        $group = $this->manager->memberships()->value('user_group_id');

        $this->patchJson(self::GROUPS."/$group", ['permitSettings' => false])->assertConflict();
        $this->assertTrue(UserGroup::findOrFail($group)->permit_settings);
    }

    public function test_groups_of_others_are_not_there(): void
    {
        $other = $this->group(Role::Author, ['context_id' => Journal::factory()->create()->id]);
        $admins = $this->group(Role::SiteAdmin, ['context_id' => null]);

        foreach ([$other, $admins] as $group) {
            $this->getJson(self::GROUPS."/$group->id")->assertNotFound();
            $this->patchJson(self::GROUPS."/$group->id", ['isOnMasthead' => true])->assertNotFound();
            $this->deleteJson(self::GROUPS."/$group->id")->assertNotFound();
        }

        $this->assertNotContains($other->id, $this->getJson(self::GROUPS)->json('data.*.id'));
    }

    public function test_who_may_do_what(): void
    {
        $group = $this->group(Role::Author);
        $access = [
            [$this->userWithRole(Role::SectionEditor, $this->journal), 200],
            [$this->userWithRole(Role::Assistant, $this->journal), 200],
            [$this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => false]), 200],
            [$this->userWithRole(Role::Author, $this->journal), 403],
            [$this->userWithRole(Role::Manager, Journal::factory()->create()), 403],
        ];

        foreach ($access as [$user, $status]) {
            Sanctum::actingAs($user);
            $this->getJson(self::GROUPS)->assertStatus($status);
            $this->getJson(self::GROUPS."/$group->id")->assertStatus($status);
            $this->postJson(self::GROUPS, ['name' => ['en' => 'x'], 'role' => 'manager', 'permitSettings' => true])->assertForbidden();
            $this->patchJson(self::GROUPS."/$group->id", ['isOnMasthead' => true])->assertForbidden();
            $this->deleteJson(self::GROUPS."/$group->id")->assertForbidden();
        }
    }

    public function test_the_list_does_not_query_per_group(): void
    {
        $few = $this->countQueries(fn () => $this->getJson(self::GROUPS)->assertOk());
        UserGroup::factory()->inStages()->count(6)->create(['context_id' => $this->journal->id]);

        $this->assertSame($few, $this->countQueries(fn () => $this->getJson(self::GROUPS)->assertOk()));
    }

    /** @param array<string, mixed> $attributes */
    private function group(Role $role, array $attributes = []): UserGroup
    {
        return UserGroup::factory()->create(['context_id' => $this->journal->id, 'role_id' => $role, ...$attributes]);
    }
}

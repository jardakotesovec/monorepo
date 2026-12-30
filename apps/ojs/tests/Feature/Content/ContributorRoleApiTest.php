<?php

namespace Tests\Feature\Content;

use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;

final class ContributorRoleApiTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->url .= '/contributorRoles';
    }

    public function test_a_role_is_created_and_renamed(): void
    {
        $this->actAs(Role::Manager);

        $id = $this->postJson($this->url, ['type' => 'reviewAssistant', 'name' => ['en' => 'Helper']])->assertCreated()
            ->assertJson(['data' => ['type' => 'reviewAssistant', 'isInUse' => false, 'can' => ['delete' => true]]])->json('data.id');
        $this->patchJson("$this->url/$id", ['name' => ['en' => 'Assistant']])->assertOk()->assertJsonPath('data.name.en', 'Assistant');
        $this->patchJson("$this->url/$id", ['type' => 'author'])->assertJsonValidationErrors(['type']);
        $this->postJson($this->url, ['type' => 'AUTHOR'])->assertJsonValidationErrors(['type', 'name']);
        $this->getJson($this->url)->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_what_is_needed_stays(): void
    {
        $this->actAs(Role::Manager);
        $author = $this->role(ContributorRoleType::Author);
        $this->deleteJson("$this->url/$author->id")->assertConflict()->assertJsonPath('code', 'last_author_role');
        $contributor = Contributor::factory()->create();
        $contributor->roles()->attach($author);
        $this->deleteJson("$this->url/$author->id")->assertConflict()->assertJsonPath('code', 'contributor_role_in_use');
        $contributor->roles()->detach($author);

        $second = $this->role(ContributorRoleType::Author);
        Contributor::factory()->create()->roles()->attach($second);
        $this->deleteJson("$this->url/$second->id")->assertConflict()->assertJsonPath('code', 'contributor_role_in_use');
        $this->deleteJson("$this->url/$author->id")->assertNoContent();
    }

    public function test_only_managers_of_the_journal_can(): void
    {
        $role = $this->role(ContributorRoleType::Editor);
        $this->getJson($this->url)->assertUnauthorized();

        $this->actAs(Role::SectionEditor);
        $this->getJson($this->url)->assertForbidden();
        $this->postJson($this->url)->assertForbidden();
        $this->patchJson("$this->url/$role->id")->assertForbidden();
        $this->deleteJson("$this->url/$role->id")->assertForbidden();

        $this->actAs(Role::Manager);
        $foreign = ContributorRole::factory()->create();
        $this->patchJson("$this->url/$foreign->id")->assertNotFound();
        $this->deleteJson("$this->url/$foreign->id")->assertNotFound();
    }

    public function test_the_list_does_not_query_per_role(): void
    {
        $this->actAs(Role::Manager);
        $this->role(ContributorRoleType::Editor);

        $this->assertSameQueries($this->url, fn () => ContributorRole::factory()->count(3)->for($this->journal)->create());
    }

    private function role(ContributorRoleType $type): ContributorRole
    {
        return ContributorRole::factory()->for($this->journal)->create(['contributor_role_identifier' => $type]);
    }
}

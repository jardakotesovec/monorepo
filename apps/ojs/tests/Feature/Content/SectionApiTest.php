<?php

namespace Tests\Feature\Content;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\User;

final class SectionApiTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->url .= '/sections';
    }

    public function test_a_section_is_created_at_the_end_and_changed(): void
    {
        $this->actAs(Role::Manager);
        $first = $this->section(['seq' => 5]);
        $form = ReviewForm::factory()->create(['assoc_id' => $this->journal->id, 'is_active' => true]);

        $id = $this->postJson($this->url, ['title' => ['en' => 'Reviews'], 'abbreviation' => ['en' => 'REV'], 'reviewFormId' => $form->id, 'abstractWordCount' => 200])
            ->assertCreated()->assertJson(['data' => ['isInactive' => false, 'isPeerReviewed' => true, 'editors' => [], 'can' => ['delete' => true]]])->json('data.id');
        $this->getJson($this->url)->assertJsonPath('data.*.id', [$first->id, $id]);

        $this->patchJson("$this->url/$id", ['title' => ['fr_CA' => 'Comptes rendus'], 'hideAuthor' => true])->assertOk()
            ->assertJsonPath('data.title', ['en' => 'Reviews', 'fr_CA' => 'Comptes rendus'])->assertJsonPath('data.hideAuthor', true);

        $form->update(['is_active' => false]);
        $this->patchJson("$this->url/$id", ['reviewFormId' => $form->id])->assertOk();
        $this->patchJson("$this->url/$first->id", ['reviewFormId' => $form->id])->assertJsonValidationErrors(['reviewFormId']);
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);
        $foreignForm = ReviewForm::factory()->create(['is_active' => true]);

        $this->postJson($this->url, ['abstractWordCount' => -1, 'reviewFormId' => $foreignForm->id, 'colour' => 'red'])
            ->assertJsonValidationErrors(['title', 'abbreviation', 'abstractWordCount', 'reviewFormId', 'colour']);
    }

    public function test_editors_are_chosen_from_those_with_the_role(): void
    {
        $this->actAs(Role::Manager);
        $section = $this->section();
        [$editor, $group] = $this->person(Role::SectionEditor);
        [$author, $authors] = $this->person(Role::Author);

        $ids = $this->getJson("/api/v2/journals/{$this->journal->path}/assignableEditors")->assertOk()->json('data.*.userId');
        $this->assertContains($editor->id, $ids);
        $this->assertNotContains($author->id, $ids);

        $this->patchJson("$this->url/$section->id", ['editors' => [['userId' => $editor->id, 'userGroupId' => $group]]])->assertOk()
            ->assertJsonPath('data.editors.0.name', $editor->name());
        foreach ([[$author->id, $authors], [$editor->id, $authors], [$this->userWithRole(Role::Manager, null)->id, $group]] as [$userId, $groupId]) {
            $this->patchJson("$this->url/$section->id", ['editors' => [['userId' => $userId, 'userGroupId' => $groupId]]])->assertJsonValidationErrors(['editors']);
        }

        $editor->memberships()->update(['date_end' => now()->subDay()]);
        $this->getJson("$this->url/$section->id")->assertJsonPath('data.editors', []);
    }

    public function test_one_section_stays_active(): void
    {
        $this->actAs(Role::Manager);
        $section = $this->section();
        $this->section(['is_inactive' => true]);

        $this->patchJson("$this->url/$section->id", ['isInactive' => true])->assertConflict()->assertJsonPath('code', 'last_active_section');
        $this->deleteJson("$this->url/$section->id")->assertConflict();

        $this->section();
        $this->patchJson("$this->url/$section->id", ['isInactive' => true])->assertOk()->assertJsonPath('data.isInactive', true);
    }

    public function test_a_section_with_submissions_cannot_be_deleted(): void
    {
        $this->actAs(Role::Manager);
        [$used, $empty] = [$this->section(), $this->section()];
        Publication::factory()->create(['section_id' => $used->id]);

        $this->deleteJson("$this->url/$used->id")->assertConflict()->assertJsonPath('code', 'section_in_use');
        $this->deleteJson("$this->url/$empty->id")->assertNoContent();
    }

    public function test_sections_are_ordered(): void
    {
        $this->actAs(Role::Manager);
        [$a, $b, $c] = [$this->section(), $this->section(), $this->section()];

        $this->putJson("$this->url/order", ['sectionIds' => [$c->id, $b->id, $a->id]])->assertNoContent();
        $this->getJson($this->url)->assertJsonPath('data.*.id', [$c->id, $b->id, $a->id]);
        $this->putJson("$this->url/order", ['sectionIds' => [Section::factory()->create()->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    public function test_who_may_do_what(): void
    {
        $open = $this->section();
        $closed = $this->section(['is_inactive' => true]);
        $this->getJson($this->url)->assertUnauthorized();

        $this->actAs(Role::Author);
        $this->getJson($this->url)->assertOk()->assertJsonPath('data.*.id', [$open->id])->assertJsonPath('data.0.editors', null)->assertJsonPath('data.0.can.update', false);
        $this->getJson("$this->url/$closed->id")->assertForbidden();

        $this->actAs(Role::SectionEditor);
        $this->getJson($this->url)->assertJsonCount(2, 'data');
        $this->postJson($this->url)->assertForbidden();
        $this->patchJson("$this->url/$open->id")->assertForbidden();
        $this->deleteJson("$this->url/$open->id")->assertForbidden();
        $this->putJson("$this->url/order")->assertForbidden();
        $this->getJson("/api/v2/journals/{$this->journal->path}/assignableEditors")->assertForbidden();
    }

    public function test_sections_of_another_journal_are_not_found(): void
    {
        $this->actAs(Role::Manager);
        $other = Section::factory()->create();

        $this->getJson("$this->url/$other->id")->assertNotFound();
        $this->patchJson("$this->url/$other->id")->assertNotFound();
        $this->deleteJson("$this->url/$other->id")->assertNotFound();
    }

    public function test_the_list_does_not_query_per_section(): void
    {
        $this->actAs(Role::Manager);
        $add = function () {
            [$editor, $group] = $this->person(Role::SectionEditor);
            $this->section()->automaticAssignments()->create(['context_id' => $this->journal->id, 'user_id' => $editor->id, 'user_group_id' => $group]);
        };
        $add();

        $this->assertSameQueries($this->url, fn () => collect(range(1, 3))->each($add));
        $this->assertSameQueries("/api/v2/journals/{$this->journal->path}/assignableEditors", fn () => collect(range(1, 3))->each($add));
    }

    /** @return array{User, int} with the id of the user group */
    private function person(Role $role): array
    {
        $user = User::factory()->create();

        return [$user, $this->giveRole($user, $role, $this->journal)->id];
    }

    /** @param array<string, mixed> $attributes */
    private function section(array $attributes = []): Section
    {
        return Section::factory()->for($this->journal)->create($attributes);
    }
}

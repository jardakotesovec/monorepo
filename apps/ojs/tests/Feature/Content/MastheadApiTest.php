<?php

namespace Tests\Feature\Content;

use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupMembership;

final class MastheadApiTest extends ContentTestCase
{
    private UserGroup $editors;

    private UserGroup $managers;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-01 12:00');
        $this->url .= '/masthead';
        $this->managers = $this->group(Role::Manager);
        $this->editors = $this->group(Role::SectionEditor);
        $this->journal->update(['enable_enrollment_masthead' => true, 'enable_enrollment_masthead_reviewers' => true, 'masthead_user_group_ids' => [$this->editors->id, $this->managers->id]]);
    }

    public function test_readers_see_who_edits_the_journal(): void
    {
        $this->member($this->editors, 'Zeman', ['date_start' => '2020-02-01']);
        $adams = $this->member($this->editors, 'Adams', ['date_start' => '2024-02-01']);
        $this->member($this->editors, 'Hidden', ['masthead' => false]);
        $this->member($this->editors, 'Undecided', ['masthead' => null]);
        $this->member($this->editors, 'Future', ['date_start' => '2027-01-01']);
        $this->member($this->editors, 'Past', ['date_start' => '2010-02-01', 'date_end' => '2012-02-01']);
        $this->member($this->managers, 'Boss');
        $this->member($this->group(Role::Reviewer), 'Reviewer');
        $this->member($this->group(Role::Assistant, false), 'Assistant');
        $this->member(UserGroup::factory()->create(['masthead' => true, 'role_id' => Role::Manager]), 'Foreign');

        $response = $this->getJson($this->url)->assertOk()->assertDontSee($adams->user->email)->assertDontSee($adams->user->username);
        $this->assertSame([$this->editors->id, $this->managers->id], $response->json('data.roles.*.userGroupId'));
        $this->assertSame(['A. Adams', 'A. Zeman'], $response->json('data.roles.0.members.*.name'));
        $this->assertSame([['from' => 2024, 'until' => null]], $response->json('data.roles.0.members.0.periods'));

        $history = $this->getJson("$this->url/history")->assertOk()->assertJsonCount(1, 'data.roles');
        $this->assertSame([['from' => 2010, 'until' => 2012]], $history->json('data.roles.0.members.0.periods'));
    }

    public function test_reviewers_of_last_year_are_thanked(): void
    {
        $review = fn (string $name, ?string $completed, ?Submission $submission = null) => ReviewAssignment::factory()->create([
            'submission_id' => $submission ?? Submission::factory()->for($this->journal), 'stage_id' => WorkflowStage::Review,
            'reviewer_id' => User::factory()->create(['given_name' => ['en' => 'A.'], 'family_name' => ['en' => $name]]), 'date_completed' => $completed,
        ]);
        $review('Zola', '2025-12-31 23:00');
        $review('Austen', '2025-01-01 00:00');
        $review('Late', '2026-01-01 00:00');
        $review('Open', null);
        $review('Foreign', '2025-05-05', Submission::factory()->create());

        $this->getJson($this->url)->assertOk()->assertJsonPath('data.reviewers.year', 2025)->assertJsonPath('data.reviewers.people.*.name', ['A. Austen', 'A. Zola']);

        $this->journal->update(['enable_enrollment_masthead_reviewers' => false]);
        $this->getJson($this->url)->assertJsonPath('data.reviewers', null);
    }

    public function test_the_journal_can_do_without(): void
    {
        $this->journal->update(['enable_enrollment_masthead' => false]);
        $this->getJson($this->url)->assertNotFound();
        $this->getJson("$this->url/history")->assertNotFound();
    }

    public function test_it_does_not_query_per_person(): void
    {
        $this->member($this->editors, 'One');

        $this->assertSameQueries($this->url, function () {
            $this->member($this->editors, 'Two');
            $this->member($this->managers, 'Three');
        });
    }

    private function group(Role $role, bool $masthead = true): UserGroup
    {
        return UserGroup::factory()->for($this->journal)->create(['role_id' => $role, 'masthead' => $masthead]);
    }

    /** @param array<string, mixed> $attributes */
    private function member(UserGroup $group, string $name, array $attributes = []): UserGroupMembership
    {
        return User::factory()->create(['given_name' => ['en' => 'A.'], 'family_name' => ['en' => $name]])
            ->memberships()->create(['user_group_id' => $group->id, 'masthead' => true, 'date_start' => '2020-01-01', ...$attributes]);
    }
}

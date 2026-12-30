<?php

namespace Tests\Feature;

use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\UserGroup;
use Tests\TestCase;

final class RolesTest extends TestCase
{
    public function test_p9_a_new_press_has_its_roles_in_their_stages(): void
    {
        $stages = $this->press->userGroups()->with('stages')->get()
            ->mapWithKeys(fn (UserGroup $group) => [str_replace('default.groups.name.', '', $group->name_locale_key) => $group->stages->map(fn ($stage) => $stage->stage_id->value)->sort()->values()->all()]);

        $this->assertSame([1, 2, 3, 4, 5], $stages['sectionEditor']);
        $this->assertSame([2], $stages['internalReviewer']);
        $this->assertSame([3], $stages['externalReviewer']);
        $this->assertSame([1, 2, 3], $stages['funding']);
        $this->assertSame([4, 5], $stages['chapterAuthor']);
        $this->assertFalse($this->press->userGroups()->where('role_id', Role::SubscriptionManager)->exists());
        $this->assertSame('Press manager', (string) $this->group('manager')->name);
        $this->assertSame('Series editor', (string) $this->group('sectionEditor')->name);
    }

    public function test_p9_everybody_can_do_what_their_role_allows(): void
    {
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $assistant = $this->person('Lars', 'Layout', 'layoutEditor');
        $reviewer = $this->person('Rosalind', 'Quillfeather', 'internalReviewer');
        $this->addParticipant($assistant, 'layoutEditor');
        $format = ['name' => ['en' => 'PDF']];

        // The manager without being assigned, the others in their submissions.
        $this->as($this->manager)->postJson($this->toPublication('publicationFormats'), $format)->assertCreated();
        $this->as($this->editor)->postJson($this->toPublication('publicationFormats'), $format)->assertCreated();
        $this->as($assistant)->postJson($this->toPublication('publicationFormats'), $format)->assertCreated();
        $this->postJson($this->toPublication('publish'))->assertForbidden();
        $this->as($this->author)->postJson($this->toPublication('publicationFormats'), $format)->assertForbidden();
        $this->as($reviewer)->getJson($this->to())->assertForbidden();
        $this->getJson($this->url('submissions'))->assertForbidden();
        $this->getJson($this->url('me/reviewAssignments'))->assertOk();
    }
}

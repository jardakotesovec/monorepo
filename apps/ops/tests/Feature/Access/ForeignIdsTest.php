<?php

namespace Tests\Feature\Access;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Galleys\Galley;
use Tests\TestCase;

/** What a request names has to belong to the preprint or server of its address, also if the user works for both servers. */
final class ForeignIdsTest extends TestCase
{
    public function test_ids_of_another_preprint_and_server_are_refused(): void
    {
        $foreign = Publication::factory()->create();
        $server = $foreign->submission->context;
        $this->giveRole($this->manager, Role::Manager, $server, ['permit_settings' => true]);
        $section = Section::factory()->create(['server_id' => $server->id]);
        $category = Category::factory()->create(['context_id' => $server->id]);
        $galley = Galley::factory()->create(['publication_id' => $foreign->id]);
        $this->as($this->manager);

        $this->patchJson($this->toPublication(), ['sectionId' => $section->id, 'categoryIds' => [$category->id]])->assertJsonValidationErrors(['sectionId', 'categoryIds.0']);
        $this->putJson($this->toPublication('galleys/order'), ['galleyIds' => [$galley->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->putJson($this->url('sections/order'), ['sectionIds' => [$section->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    /** Whoever sends a preprint to a section, only sends it to one of this server. */
    public function test_a_new_preprint_goes_to_a_section_of_the_server(): void
    {
        $this->as($this->author)->postJson($this->url('submissions'), ['locale' => 'en', 'title' => ['en' => 'On moss'], 'sectionId' => Section::factory()->create()->id])
            ->assertJsonValidationErrors('sectionId');
    }
}

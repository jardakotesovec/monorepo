<?php

namespace Tests\Feature\Access;

use App\Models\PublicationFormat;
use App\Models\Representative;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\SubmissionFile;
use Tests\TestCase;

/** What a request names has to belong to the book or press of its address, also if the user works for both presses. */
final class ForeignIdsTest extends TestCase
{
    private Publication $foreign;

    private Series $foreignSeries;

    private Category $foreignCategory;

    protected function setUp(): void
    {
        parent::setUp();
        $this->foreign = Publication::factory()->create();
        $press = $this->foreign->submission->context;
        $this->giveRole($this->manager, Role::Manager, $press, ['permit_settings' => true]);
        $this->foreignSeries = Series::create(['press_id' => $press->id, 'path' => 'ferns', 'seq' => 1, 'title' => ['en' => 'Ferns']]);
        $this->foreignCategory = Category::factory()->create(['context_id' => $press->id]);
        $this->as($this->manager);
    }

    public function test_of_another_book(): void
    {
        $contributor = Contributor::factory()->create(['publication_id' => $this->foreign->id]);
        $format = PublicationFormat::create(['publication_id' => $this->foreign->id, 'name' => ['en' => 'PDF'], 'entry_key' => PublicationFormat::DIGITAL, 'seq' => 1]);
        $file = SubmissionFile::factory()->create(['submission_id' => $this->foreign->submission_id, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id]);
        $agent = Representative::create(['submission_id' => $this->foreign->submission_id, 'role' => '08', 'name' => 'Agents', 'is_supplier' => false]);
        $chapter = $this->addChapter('Mosses');
        $own = $this->addFormat('PDF');

        $this->patchJson($this->toPublication("chapters/$chapter->id"), ['contributorIds' => [$contributor->id], 'fileIds' => [$file->id]])->assertJsonValidationErrors(['contributorIds.0', 'fileIds.0']);
        $this->postJson($this->toPublication("publicationFormats/$own->id/product/markets"), ['agentId' => $agent->id])->assertJsonValidationErrors('agentId');
        $this->putJson($this->toPublication("publicationFormats/$own->id/files/$file->id/terms"), ['salesType' => 'openAccess'])->assertNotFound();
        $this->putJson($this->toPublication('publicationFormats/order'), ['publicationFormatIds' => [$format->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->patchJson($this->toPublication(), ['categoryIds' => [$this->foreignCategory->id], 'sectionId' => $this->foreignSeries->id])->assertJsonValidationErrors(['categoryIds.0', 'sectionId']);
    }

    public function test_of_another_press(): void
    {
        $catalog = $this->url('catalog');
        $form = ReviewForm::factory()->create(['assoc_type' => $this->foreign->submission->context->getMorphClass(), 'assoc_id' => $this->foreign->submission->context_id, 'is_active' => true]);

        $this->getJson("$catalog?sectionId={$this->foreignSeries->id}")->assertJsonValidationErrors('sectionId');
        $this->getJson("$catalog?categoryId={$this->foreignCategory->id}")->assertJsonValidationErrors('categoryId');
        $this->patchJson("$catalog/{$this->submission->id}", ['categoryId' => $this->foreignCategory->id, 'isFeatured' => true])->assertJsonValidationErrors('categoryId');
        $this->patchJson("$catalog/{$this->foreign->submission_id}", ['isFeatured' => true])->assertNotFound();
        $this->putJson("$catalog/order", ['submissionIds' => [$this->foreign->submission_id]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->putJson($this->url('sections/order'), ['sectionIds' => [$this->foreignSeries->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->postJson($this->url('sections'), ['title' => ['en' => 'Mosses'], 'path' => 'mosses', 'reviewFormId' => $form->id])->assertJsonValidationErrors('reviewFormId');
    }

    /** What is chosen for the catalog is for managers. */
    public function test_the_catalog_is_for_managers(): void
    {
        foreach ([$this->editor, $this->author, $this->userWithRole(Role::Manager, $this->foreign->submission->context)] as $person) {
            $this->as($person)->patchJson($this->url("catalog/{$this->submission->id}"), ['isFeatured' => true])->assertForbidden();
        }

        $this->guest()->patchJson($this->url("catalog/{$this->submission->id}"), ['isFeatured' => true])->assertUnauthorized();
    }
}

<?php

namespace Tests\Feature\Content;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\User;

/** Image, editors and subcategories. For the rest see CategoryApiTest. */
final class CategoryExtrasApiTest extends ContentTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->url .= '/categories';
    }

    public function test_a_category_has_an_image_and_editors(): void
    {
        $user = $this->actAs(Role::Manager);
        $editor = User::factory()->create();
        $group = $this->giveRole($editor, Role::SectionEditor, $this->journal);

        $response = $this->postJson($this->url, [
            'path' => 'physics', 'title' => ['en' => 'Physics'], 'sortOption' => 'titleAsc',
            'image' => ['uploadId' => $this->upload($user), 'altText' => 'Atoms'],
            'editors' => [['userId' => $editor->id, 'userGroupId' => $group->id]],
        ])->assertCreated()->assertJsonPath('data.image.altText', 'Atoms')->assertJsonPath('data.editors.0.userId', $editor->id)->assertJsonPath('data.sortOption', 'titleAsc');
        $path = "journals/{$this->journal->id}/".basename($response->json('data.image.url'));
        Storage::disk('public')->assertExists($path);

        $this->patchJson("$this->url/{$response->json('data.id')}", ['image' => ['altText' => 'Molecules']])->assertOk()->assertJsonPath('data.image.altText', 'Molecules');
        $this->patchJson("$this->url/{$response->json('data.id')}", ['image' => null, 'editors' => []])->assertOk()->assertJsonPath('data.image', null)->assertJsonPath('data.editors', []);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_only_images_and_known_orders_are_accepted(): void
    {
        $user = $this->actAs(Role::Manager);

        $this->postJson($this->url, [
            'path' => 'a', 'title' => ['en' => 'A'], 'sortOption' => 'random',
            'image' => ['uploadId' => $this->upload($user, UploadedFile::fake()->create('virus.exe', 1))],
        ])->assertJsonValidationErrors(['image.uploadId', 'sortOption']);
    }

    public function test_subcategories_and_images_go_with_the_category(): void
    {
        $this->actAs(Role::Manager);
        Storage::disk('public')->put($image = "journals/{$this->journal->id}/child.png", 'x');
        $parent = Category::factory()->for($this->journal)->create();
        $child = Category::factory()->for($this->journal)->create(['parent_id' => $parent->id, 'image' => ['name' => 'child.png', 'uploadName' => 'child.png']]);
        Category::factory()->for($this->journal)->create(['parent_id' => $child->id]);

        $this->deleteJson("$this->url/$parent->id")->assertNoContent();

        $this->assertSame(0, $this->journal->categories()->count());
        Storage::disk('public')->assertMissing($image);
    }

    public function test_editors_are_not_told_to_everybody(): void
    {
        Category::factory()->for($this->journal)->create();
        $this->actAs(Role::Assistant);

        $this->getJson($this->url)->assertOk()->assertJsonPath('data.0.editors', null);
    }
}

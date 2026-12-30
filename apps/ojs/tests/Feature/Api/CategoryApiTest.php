<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class CategoryApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->url = "/api/v2/journals/{$this->journal->path}/categories";
    }

    public function test_it_creates_and_shows_a_category(): void
    {
        $this->actAs(Role::Manager);

        $response = $this->postJson($this->url, ['path' => 'physics', 'title' => ['en' => 'Physics']])->assertCreated();

        $response->assertJson(['data' => [
            'path' => 'physics',
            'title' => ['en' => 'Physics'],
            'parentId' => null,
            'can' => ['update' => true, 'delete' => true],
        ]]);
        $this->getJson("$this->url/{$response->json('data.id')}")->assertOk()->assertJsonPath('data.title.en', 'Physics');
    }

    public function test_a_patch_changes_only_what_is_sent(): void
    {
        $this->actAs(Role::Manager);
        $category = $this->category(['title' => ['en' => 'Physics', 'fr_CA' => 'Physique'], 'description' => ['en' => 'Text']]);

        $this->patchJson("$this->url/$category->id", ['title' => ['en' => 'Physical sciences']])->assertOk()
            ->assertJsonPath('data.title', ['en' => 'Physical sciences', 'fr_CA' => 'Physique'])
            ->assertJsonPath('data.description', ['en' => 'Text']);

        $this->patchJson("$this->url/$category->id", ['title' => ['fr_CA' => null]])->assertOk()
            ->assertJsonPath('data.title', ['en' => 'Physical sciences']);
    }

    public function test_invalid_input_is_reported_by_property(): void
    {
        $this->actAs(Role::Manager);
        $this->category(['path' => 'taken']);

        $this->postJson($this->url, ['path' => 'taken', 'title' => ['de' => 'Physik'], 'colour' => 'red'])
            ->assertUnprocessable()
            ->assertHeader('Content-Type', 'application/problem+json')
            ->assertJsonPath('code', 'validation_failed')
            ->assertJsonValidationErrors(['path' => __('grid.category.pathExists'), 'title', 'title.en', 'colour']);
        $this->postJson($this->url, ['path' => 'sci/phys', 'title' => ['en' => 'Physics']])
            ->assertJsonValidationErrors(['path' => __('grid.category.path.format')]);
    }

    public function test_the_list_is_in_the_order_of_the_language(): void
    {
        $this->actAs(Role::Manager);
        foreach (['zoology', 'Écologie', 'Part 10', 'Part 2', 'Arts'] as $title) {
            $this->category(['title' => ['en' => $title]]);
        }

        $this->getJson($this->url)->assertOk()->assertJsonPath('data.*.title.en', ['Arts', 'Écologie', 'Part 2', 'Part 10', 'zoology']);
    }

    public function test_a_category_cannot_be_moved_below_itself(): void
    {
        $this->actAs(Role::Manager);
        $parent = $this->category();
        $child = $this->category(['parent_id' => $parent->id]);

        $this->patchJson("$this->url/$parent->id", ['parentId' => $child->id])->assertUnprocessable();
        $this->patchJson("$this->url/$child->id", ['parentId' => null])->assertOk()->assertJsonPath('data.parentId', null);
    }

    public function test_permissions(): void
    {
        $category = $this->category();

        $this->getJson($this->url)->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');

        $this->actAs(Role::SectionEditor);
        $this->getJson($this->url)->assertOk()->assertJsonPath('data.0.can', ['update' => false, 'delete' => false]);
        $this->deleteJson("$this->url/$category->id")->assertForbidden()->assertJsonPath('code', 'forbidden')->assertJsonPath('detail', __('api.403.unauthorized'));

        $this->actAs(Role::Author);
        $this->getJson($this->url)->assertForbidden();
    }

    public function test_categories_of_another_journal_are_not_found(): void
    {
        $this->actAs(Role::Manager);
        $other = Category::factory()->create();

        $this->deleteJson("$this->url/$other->id")->assertNotFound();
    }

    public function test_the_list_does_not_query_per_category(): void
    {
        $this->actAs(Role::Manager);
        Category::factory()->count(8)->for($this->journal)->create();

        DB::enableQueryLog();
        $this->getJson($this->url)->assertOk()->assertJsonCount(8, 'data');

        $this->assertLessThanOrEqual(9, count(DB::getQueryLog()));
    }

    private function actAs(Role $role): void
    {
        Sanctum::actingAs($this->userWithRole($role, $this->journal));
    }

    /** @param array<string, mixed> $attributes */
    private function category(array $attributes = []): Category
    {
        return Category::factory()->for($this->journal)->create($attributes);
    }
}

<?php

namespace Tests\Feature\Content;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Highlight;
use Tests\ActsAsSiteAdmin;

final class HighlightApiTest extends ContentTestCase
{
    use ActsAsSiteAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->url .= '/highlights';
    }

    public function test_a_highlight_is_created_changed_and_deleted(): void
    {
        $user = $this->actAs(Role::Manager);
        $first = $this->highlight();

        $response = $this->postJson($this->url, ['title' => ['en' => '<i>New</i> issue'], 'urlText' => ['en' => 'Read'], 'url' => 'https://example.org/a', 'image' => ['uploadId' => $this->upload($user), 'altText' => 'Cover']])
            ->assertCreated()->assertJsonPath('data.title.en', '<i>New</i> issue');
        $url = "$this->url/{$response->json('data.id')}";
        $file = "journals/{$this->journal->id}/highlights/".basename($response->json('data.image.url'));
        Storage::disk('public')->assertExists($file);
        $this->getJson($this->url)->assertJsonPath('data.*.id', [$first->id, $response->json('data.id')]);

        $this->patchJson($url, ['url' => '/physics/about', 'image' => ['altText' => 'Another']])->assertOk()->assertJsonPath('data.image.altText', 'Another');
        $this->deleteJson($url)->assertNoContent();
        Storage::disk('public')->assertMissing($file);
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);

        $this->postJson($this->url, ['url' => 'javascript:alert(1)'])->assertJsonValidationErrors(['title', 'urlText', 'url']);
        $this->postJson($this->url, ['url' => '//evil.example'])->assertJsonValidationErrors(['url']);
    }

    public function test_highlights_are_ordered(): void
    {
        $this->actAs(Role::Manager);
        [$a, $b, $c] = [$this->highlight(), $this->highlight(), $this->highlight()];

        $this->putJson("$this->url/order", ['highlightIds' => [$c->id, $b->id, $a->id]])->assertNoContent();
        $this->getJson($this->url)->assertJsonPath('data.*.id', [$c->id, $b->id, $a->id]);
        $this->putJson("$this->url/order", ['highlightIds' => [Highlight::factory()->create()->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    public function test_the_site_has_highlights_of_its_own(): void
    {
        $mine = $this->highlight();
        $this->actAsSiteAdmin();

        $id = $this->postJson('/api/v2/site/highlights', ['title' => ['en' => 'Journals'], 'urlText' => ['en' => 'See'], 'url' => 'https://example.org'])->assertCreated()->json('data.id');
        $this->getJson("/api/v2/site/highlights/$id")->assertOk();
        $this->putJson('/api/v2/site/highlights/order', ['highlightIds' => [$id]])->assertNoContent();
        $this->getJson('/api/v2/site/highlights')->assertJsonCount(1, 'data');
        $this->deleteJson("/api/v2/site/highlights/$mine->id")->assertNotFound();
        $this->deleteJson("$this->url/$id")->assertNotFound();
    }

    public function test_only_managers_can(): void
    {
        $id = $this->highlight()->id;
        $this->getJson($this->url)->assertUnauthorized();
        $this->actAs(Role::SectionEditor);

        $this->getJson($this->url)->assertForbidden();
        $this->postJson($this->url)->assertForbidden();
        $this->putJson("$this->url/order")->assertForbidden();
        $this->patchJson("$this->url/$id")->assertForbidden();
        $this->deleteJson("$this->url/$id")->assertForbidden();
    }

    public function test_the_list_does_not_query_per_highlight(): void
    {
        $this->actAs(Role::Manager);
        $this->highlight();

        $this->assertSameQueries($this->url, fn () => Highlight::factory()->count(4)->for($this->journal)->create());
    }

    private function highlight(): Highlight
    {
        return Highlight::factory()->for($this->journal)->create();
    }
}

<?php

namespace Tests\Feature;

use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section as Series;
use Tests\ShelvesBooks;
use Tests\TestCase;

final class SeriesApiTest extends TestCase
{
    use ShelvesBooks;

    public function test_a_series_is_created_changed_and_listed(): void
    {
        $this->press->update(['supported_form_locales' => ['en', 'fr_CA']]);
        $id = $this->as($this->manager)->postJson($this->url('sections'), [
            'title' => ['en' => 'Mosses of the North'], 'prefix' => ['en' => 'The'], 'subtitle' => ['en' => 'A Survey'],
            'path' => 'north', 'onlineIssn' => '2049-3630', 'sortOption' => 'seriesPosition-ASC',
        ])->assertCreated()->assertJson(['data' => ['isInactive' => false, 'isFeatured' => false, 'path' => 'north', 'prefix' => ['en' => 'The']]])->json('data.id');
        $this->patchJson($this->url("sections/$id"), ['isFeatured' => true, 'title' => ['fr_CA' => 'Mousses du Nord']])->assertOk()
            ->assertJsonPath('data.isFeatured', true)->assertJsonPath('data.onlineIssn', '2049-3630')->assertJsonPath('data.title.en', 'Mosses of the North');

        $other = $this->addSeries('south');
        $this->putJson($this->url('sections/order'), ['sectionIds' => [$other, $id]])->assertNoContent();
        $this->getJson($this->url('sections'))->assertOk()->assertJsonPath('data.*.path', ['south', 'north']);

        $this->patchJson($this->url("sections/$id"), ['isInactive' => true])->assertOk();
        $this->as($this->author)->getJson($this->url('sections'))->assertJsonPath('data.*.path', ['south'])->assertJsonPath('data.0.editors', null);
        $this->postJson($this->url('sections'))->assertForbidden();
        $this->patchJson($this->url("sections/$other"))->assertForbidden();
    }

    public function test_input_is_validated(): void
    {
        $id = $this->as($this->manager)->addSeries('north');

        foreach (['north', 'a/b', 'a b', ''] as $path) {
            $this->postJson($this->url('sections'), ['title' => ['en' => 'More'], 'path' => $path])->assertJsonValidationErrors('path');
        }

        $this->patchJson($this->url("sections/$id"), ['path' => 'north'])->assertOk();
        // From 3.6. It stays until somebody changes it.
        Series::query()->whereKey($id)->update(['path' => 'far/north']);
        $this->patchJson($this->url("sections/$id"), ['path' => 'far/north', 'isFeatured' => true])->assertOk();
        $this->patchJson($this->url("sections/$id"), ['path' => 'very/far/north'])->assertJsonValidationErrors('path');

        $this->patchJson($this->url("sections/$id"), ['sortOption' => 'size', 'onlineIssn' => '1234'])->assertJsonValidationErrors(['sortOption', 'onlineIssn']);
        $this->patchJson($this->url("sections/$id"), ['onlineIssn' => '2049-3630'])->assertOk();
        $this->patchJson($this->url("sections/$id"), ['printIssn' => '2049-3630'])->assertJsonValidationErrors(['printIssn' => 'must not be the same']);
    }

    /** In every language that has a title. */
    public function test_the_prefix_is_a_part_of_the_name_in_lists(): void
    {
        $series = $this->series('mosses', ['prefix' => ['en' => 'The', 'fr_CA' => 'Les'], 'title' => ['de' => 'Moose', 'en' => 'Mosses']]);
        $this->publication()->update(['series_id' => $series->id]);

        $this->as($this->manager)->getJson($this->url('submissions?view=active'))->assertJsonPath('data.0.section.title', ['de' => 'Moose', 'en' => 'The Mosses']);
        $this->getJson($this->url('submissionFilters'))->assertJsonFragment(['label' => 'The Mosses']);
    }

    /** A book needs no series. */
    public function test_every_series_can_be_closed_but_only_an_empty_one_deleted(): void
    {
        $id = $this->as($this->manager)->addSeries('north');
        $this->publication()->update(['series_id' => $id]);

        $this->patchJson($this->url("sections/$id"), ['isInactive' => true])->assertOk()->assertJsonPath('data.isInactive', true);
        $this->deleteJson($this->url("sections/$id"))->assertConflict()->assertJsonPath('code', 'section_in_use');

        $this->publication()->update(['series_id' => null]);
        $this->deleteJson($this->url("sections/$id"))->assertNoContent();
        $this->assertSame(0, Series::query()->count());
    }

    public function test_a_series_belongs_to_categories(): void
    {
        [$science, $art] = array_map(fn (string $path) => Category::create(['context_id' => $this->press->id, 'path' => $path, 'title' => ['en' => $path]]), ['science', 'art']);
        $elsewhere = Category::factory()->create();
        $id = $this->as($this->manager)->addSeries('north');

        $this->patchJson($this->url("sections/$id"), ['categoryIds' => [$science->id, $art->id]])->assertOk();
        $this->patchJson($this->url("sections/$id"), ['isFeatured' => true])->assertOk();
        $this->assertEqualsCanonicalizing([$science->id, $art->id], $this->getJson($this->url('sections'))->json('data.0.categoryIds'));
        $this->patchJson($this->url("sections/$id"), ['categoryIds' => []])->assertOk()->assertJsonPath('data.categoryIds', []);
        $this->patchJson($this->url("sections/$id"), ['categoryIds' => [$elsewhere->id]])->assertJsonValidationErrors('categoryIds.0');
    }

    private function addSeries(string $path): int
    {
        return $this->postJson($this->url('sections'), ['title' => ['en' => $path], 'path' => $path])->assertCreated()->json('data.id');
    }
}

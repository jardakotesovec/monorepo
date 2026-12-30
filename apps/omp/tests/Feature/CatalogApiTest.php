<?php

namespace Tests\Feature;

use App\Models\Feature;
use App\Models\NewRelease;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Actions\Submissions\DeleteSubmission;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Submission;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** Which books stand first on the pages of the catalog, and which are new releases. */
final class CatalogApiTest extends TestCase
{
    use ShelvesBooks;

    private Series $series;

    private Category $category;

    private Submission $moss;

    private Submission $fern;

    private Submission $lichen;

    protected function setUp(): void
    {
        parent::setUp();
        $this->series = $this->series('plants', ['prefix' => ['en' => 'The']]);
        $this->category = $this->category('green');
        $this->moss = $this->book('Moss', '2026-03-01', $this->series, $this->category);
        $this->fern = $this->book('Fern', '2026-02-01', $this->series, $this->category);
        $this->lichen = $this->book('Lichen', '2026-01-01');
        $this->as($this->manager);
    }

    public function test_books_are_featured_and_ordered(): void
    {
        $this->assertBooks([$this->moss, $this->fern, $this->lichen], $this->getJson($this->url('catalog')))->assertJsonPath('data.*.section.title', ['The Plants', 'The Plants', null])
            ->assertJsonPath('data.0.url', url("/moss/catalog/book/{$this->moss->id}"));

        $this->change($this->fern, ['isFeatured' => true])->assertJsonPath('data.isFeatured', true)->assertJsonPath('data.isNewRelease', false);
        // The last one that was chosen is the first.
        $this->change($this->lichen, ['isFeatured' => true]);
        $this->assertBooks([$this->lichen, $this->fern, $this->moss], $this->getJson($this->url('catalog')))
            ->assertJsonPath('data.*.isFeatured', [true, true, false]);

        $this->putJson($this->url('catalog/order'), ['submissionIds' => [$this->fern->id, $this->lichen->id]])->assertNoContent();
        $this->assertBooks([$this->fern, $this->lichen], $this->getJson($this->url('catalog?isFeatured=true')));
        $this->putJson($this->url('catalog/order'), ['submissionIds' => [$this->moss->id]])->assertConflict();

        $this->change($this->fern, ['isFeatured' => false]);
        $this->assertBooks([$this->lichen, $this->moss, $this->fern], $this->getJson($this->url('catalog')));
    }

    /** In 3.6 the marks of one page could be taken for those of another. */
    public function test_every_page_has_its_own_choice(): void
    {
        $this->change($this->fern, ['isFeatured' => true, 'sectionId' => $this->series->id])->assertJsonPath('data.isFeatured', true);
        $this->change($this->fern, ['isNewRelease' => true, 'categoryId' => $this->category->id])->assertJsonPath('data.isFeatured', false)->assertJsonPath('data.isNewRelease', true);

        $this->assertBooks([$this->fern, $this->moss], $this->getJson($this->url("catalog?sectionId={$this->series->id}")))->assertJsonPath('data.*.isNewRelease', [false, false]);
        $this->assertBooks([$this->moss, $this->fern], $this->getJson($this->url("catalog?categoryId={$this->category->id}")))
            ->assertJsonPath('data.*.isFeatured', [false, false])->assertJsonPath('data.*.isNewRelease', [false, true]);
        $this->getJson($this->url('catalog'))->assertJsonPath('data.*.isFeatured', [false, false, false]);

        // It is not in the series.
        $this->patchJson($this->url("catalog/{$this->lichen->id}"), ['isFeatured' => true, 'sectionId' => $this->series->id])->assertNotFound();
    }

    public function test_books_are_searched_and_filtered(): void
    {
        $this->assertBooks([$this->fern], $this->getJson($this->url('catalog?search=fern')));
        $this->assertBooks([], $this->getJson($this->url("catalog?search=lichen&sectionId={$this->series->id}")));
        $this->getJson($this->url('catalog?sectionId=999'))->assertJsonValidationErrors('sectionId');
        $this->getJson($this->url("catalog?sectionId={$this->series->id}&categoryId={$this->category->id}"))->assertJsonValidationErrors('sectionId');
        // The one of the set-up is not online.
        $this->patchJson($this->url("catalog/{$this->submission->id}"), ['isFeatured' => true])->assertNotFound();
    }

    public function test_only_managers_choose(): void
    {
        foreach ([$this->editor, $this->author] as $user) {
            $this->as($user)->getJson($this->url('catalog'))->assertForbidden();
            $this->patchJson($this->url("catalog/{$this->moss->id}"), ['isFeatured' => true])->assertForbidden();
            $this->putJson($this->url('catalog/order'), ['submissionIds' => []])->assertForbidden();
            $this->assertNotContains('manageCatalog', $this->getJson($this->url('me'))->json('data.permissions'));
        }

        $this->assertContains('manageCatalog', $this->as($this->manager)->getJson($this->url('me'))->json('data.permissions'));
    }

    public function test_nothing_stays_behind_of_what_is_deleted(): void
    {
        $empty = $this->series('empty');

        foreach ([[], ['sectionId' => $this->series->id], ['categoryId' => $this->category->id]] as $place) {
            $this->change($this->moss, ['isFeatured' => true, 'isNewRelease' => true, ...$place]);
        }

        // Left from when the book was in this series.
        $row = ['submission_id' => $this->moss->id, 'assoc_type' => $empty->getMorphClass(), 'assoc_id' => $empty->id];
        Feature::create([...$row, 'seq' => 1]);
        NewRelease::create($row);

        $this->deleteJson($this->url("sections/$empty->id"))->assertNoContent();
        $this->assertSame([3, 3], [Feature::query()->count(), NewRelease::query()->count()]);

        $this->deleteJson($this->url("categories/{$this->category->id}"))->assertNoContent();
        $this->assertSame([2, 2], [Feature::query()->count(), NewRelease::query()->count()]);

        $this->moss->currentPublication->update(['status' => PublicationStatus::Queued]);
        app(DeleteSubmission::class)->handle($this->moss, $this->manager);
        $this->assertSame([0, 0], [Feature::query()->count(), NewRelease::query()->count()]);
    }

    public function test_more_books_need_no_more_queries(): void
    {
        $this->assertSameQueries($this->url('catalog'), fn () => array_map(fn (string $title) => $this->book($title, '2025-01-01', $this->series, $this->category), ['Agate', 'Basalt', 'Chalk']));
    }

    /** @param array<string, mixed> $changes */
    private function change(Submission $book, array $changes): TestResponse
    {
        return $this->patchJson($this->url("catalog/$book->id"), $changes)->assertOk();
    }

    /** @param list<Submission> $books */
    private function assertBooks(array $books, TestResponse $response): TestResponse
    {
        return $response->assertOk()->assertJsonPath('data.*.id', array_map(fn (Submission $book) => $book->id, $books));
    }
}

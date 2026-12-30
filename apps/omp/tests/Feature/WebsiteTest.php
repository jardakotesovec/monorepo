<?php

namespace Tests\Feature;

use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Section as Series;
use Tests\TestCase;

/** What readers see, in Eidos. */
final class WebsiteTest extends TestCase
{
    private int $whole;

    private int $part;

    protected function setUp(): void
    {
        parent::setUp();
        $series = Series::create(['press_id' => $this->press->id, 'path' => 'plants', 'seq' => 1, 'title' => ['en' => 'Plants']]);
        $this->submission->update(['stage_id' => WorkflowStage::Production]);
        $this->publication()->update(['abstract' => ['en' => '<p>Moss is green.</p>'], 'series_id' => $series->id]);
        $chapter = $this->addChapter('Liverworts', Contributor::factory()->create(['publication_id' => $this->publication()->id, 'given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]));
        $format = $this->addFormat('PDF');
        $this->as($this->manager);
        $this->whole = $this->addFile('galley', 'Whole.pdf', ['publicationFormatId' => $format->id]);
        $this->part = $this->addFile('galley', 'Liverworts.pdf', ['publicationFormatId' => $format->id, 'chapterId' => $chapter->id]);
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();
        $this->guest();
    }

    public function test_p8_the_catalog_and_its_series_have_the_book(): void
    {
        $category = Category::create(['context_id' => $this->press->id, 'path' => 'green', 'title' => ['en' => 'Green']]);
        $category->publications()->attach($this->publication()->id);

        foreach (['moss/catalog', 'moss/catalog/series/plants', 'moss/catalog/category/green'] as $address) {
            $this->get("/$address")->assertOk()->assertSee('On moss')->assertSee("/catalog/book/{$this->submission->id}");
        }

        $this->get('/moss')->assertSee('/catalog"', false);
        $this->get('/moss/catalog/series/animals')->assertNotFound();
    }

    public function test_p8_the_page_of_a_book_has_its_chapters_and_formats(): void
    {
        $format = $this->publication()->publicationFormats()->sole();

        $this->get("/moss/catalog/book/{$this->submission->id}")->assertOk()
            ->assertSee('Moss is green.')->assertSee('Liverworts')->assertSee('Ada Lovelace')->assertSee('Plants')
            ->assertSee("/catalog/view/{$this->submission->id}/$format->id/$this->whole")
            ->assertSee("/catalog/view/{$this->submission->id}/$format->id/$this->part");
        $download = $this->get("/moss/catalog/download/{$this->submission->id}/$format->id/$this->part")->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('Liverworts.pdf', $download->headers->get('Content-Disposition'));
    }

    public function test_p8_the_page_of_an_older_version_leads_to_the_new_one(): void
    {
        $old = $this->publication();
        $new = $this->as($this->manager)->postJson($this->toPublication('versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertCreated()->json('data.id');
        $this->postJson($this->to("publications/$new/publish"))->assertOk();

        $this->guest()->get("/moss/catalog/book/{$this->submission->id}/version/$old->id")->assertOk()->assertSee('outdated version')->assertSee('Liverworts');
    }

    public function test_p8_readers_do_not_get_what_is_not_offered(): void
    {
        $format = $this->publication()->publicationFormats()->sole();
        $book = "/moss/catalog/book/{$this->submission->id}";
        $file = "/moss/catalog/download/{$this->submission->id}/$format->id/$this->whole";

        $this->as($this->manager)->putJson($this->toPublication("publicationFormats/$format->id/files/$this->whole/terms"), ['salesType' => 'notAvailable'])->assertOk();
        $this->guest()->get($file)->assertNotFound();
        $this->get($book)->assertOk()->assertDontSee(str_replace('download', 'view', $file));

        $this->as($this->manager)->patchJson($this->toPublication("publicationFormats/$format->id"), ['isAvailable' => false])->assertOk();
        $this->guest()->get("/moss/catalog/download/{$this->submission->id}/$format->id/$this->part")->assertNotFound();

        $this->as($this->manager)->postJson($this->toPublication('unpublish'))->assertOk();
        $this->guest()->get($book)->assertNotFound();
        $this->get($file)->assertNotFound();
    }
}

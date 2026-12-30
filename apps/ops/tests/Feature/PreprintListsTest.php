<?php

namespace Tests\Feature;

use App\Enums\UsageType;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Enums\CategoryOrder;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionMetric;
use Tests\PostsPreprints;
use Tests\TestCase;

/** The lists of preprints: home page, archive, sections and categories. */
final class PreprintListsTest extends TestCase
{
    use PostsPreprints;

    public function test_the_archive_has_all_preprints_and_leads_to_the_search_and_the_categories(): void
    {
        $science = $this->category('science');
        $this->category('biology', ['parent_id' => $science->id]);
        [$fern, $moss] = [$this->preprint('Fern', '2026-01-01'), $this->preprint('Moss', '2026-02-01')];

        $page = $this->guest()->get('/moss/preprints')->assertOk()->assertSee('Archives')
            ->assertSee('action="http://localhost/moss/en/search"', false)
            ->assertSee('<li class="category_science"><a href="http://localhost/moss/en/preprints/category/science">', false)->assertDontSee('Biology');
        $this->assertPreprints([$moss, $fern], $page);
    }

    public function test_an_empty_archive_says_so(): void
    {
        $this->guest()->get('/moss/preprints')->assertOk()->assertSee('Nothing has been posted on this server yet.');
    }

    public function test_long_lists_have_pages(): void
    {
        $plants = $this->section('plants');
        [$fern, $moss] = [$this->preprint('Fern', '2026-01-01', $plants), $this->preprint('Moss', '2026-02-01', $plants)];
        $this->server->update(['items_per_page' => 1]);
        $this->guest();

        foreach (['/moss/preprints', '/moss/preprints/section/plants'] as $list) {
            $this->assertPreprints([$moss], $this->get($list))->assertViewHas('preprints', fn ($all) => $all->total() === 2 && $all->lastPage() === 2);
            $this->assertPreprints([$fern], $this->get("$list?page=2"));
            $this->get("$list?page=2")->assertSee('hreflang="fr-CA" href="'.url(str_replace('/moss', '/moss/fr_CA', $list)).'?page=2"', false);
            $this->get("$list?page=3")->assertNotFound();
            $this->get("$list/2")->assertMovedPermanently()->assertRedirect("$list?page=2");
        }
        $this->get('/moss/preprints/index/2')->assertMovedPermanently()->assertRedirect('/moss/preprints?page=2');
        $this->get('/moss/preprints/index')->assertMovedPermanently()->assertRedirect('/moss/preprints');
        $this->get('/moss/preprints/nothing')->assertNotFound();
        $this->get('/moss/preprints/section/plants/nothing')->assertNotFound();
    }

    public function test_a_section_has_its_preprints_also_when_it_takes_no_more(): void
    {
        $plants = $this->section('plants', ['is_inactive' => true, 'description' => ['en' => '<p>All that is green.</p>']]);
        $this->section('plants', ['title' => ['en' => 'The same path again']]);
        $this->section('stones');
        [$fern, $moss] = [$this->preprint('Fern', '2026-01-01', $plants), $this->preprint('Moss', '2026-02-01', $plants)];
        $this->preprint('Elsewhere', '2026-03-01');

        $page = $this->guest()->get('/moss/preprints/section/plants')->assertOk()
            ->assertViewHas('section', fn (Section $section) => $section->is($plants))->assertViewHas('title', 'Plants')->assertSee('All that is green.');
        $this->assertPreprints([$moss, $fern], $page);

        $this->get('/moss/preprints/section/stones')->assertOk()->assertSee('Nothing has been posted in this section yet.');
        $this->get('/moss/preprints/section/Plants')->assertMovedPermanently()->assertRedirect('/moss/preprints/section/plants');
        $this->get('/moss/preprints/section/animals')->assertNotFound();
        $this->get('/moss/preprints/section')->assertNotFound();
    }

    public function test_a_category_has_its_place_among_the_others(): void
    {
        $science = $this->category('science');
        $biology = $this->category('biology', ['parent_id' => $science->id, 'sort_option' => CategoryOrder::TitleDesc, 'description' => ['en' => '<p>Life.</p>'], 'image' => ['name' => 'a.png', 'uploadName' => 'a.png']]);
        $this->category('botany', ['parent_id' => $biology->id]);
        $this->category('art');
        [$fern, $moss] = [$this->preprint('Fern', '2026-03-01', $biology), $this->preprint('Moss', '2026-02-01', $biology)];

        $page = $this->guest()->get('/moss/preprints/category/biology')->assertOk()
            ->assertViewHas('thumbnail', fn (array $image) => str_ends_with($image['url'], "contexts/{$this->server->id}/a.png"))
            ->assertSee('Life.')->assertSee('2 Items')->assertSee('/preprints/category/science"', false)
            ->assertSeeInOrder(['Subcategories', '/moss/en/preprints/category/botany"'], false);
        $this->assertPreprints([$moss, $fern], $page);

        $this->server->update(['items_per_page' => 1]);
        $this->assertPreprints([$fern], $this->get('/moss/preprints/category/biology?categoryPage=2'));
        $this->get('/moss/preprints/category/art')->assertOk()->assertSee('Nothing has been published in this category yet.')->assertDontSee('Subcategories');

        $this->get('/moss/preprints/category/Biology')->assertRedirect('/moss/preprints/category/biology');
        $this->get('/moss/catalog/category/biology')->assertMovedPermanently()->assertRedirect('/moss/preprints/category/biology');
        $this->get('/moss/catalog/category/biology?categoryPage=2')->assertMovedPermanently()->assertRedirect('/moss/preprints/category/biology?categoryPage=2');
        foreach (['preprints', 'catalog'] as $address) {
            $this->get("/moss/$address/category/biology/2")->assertMovedPermanently()->assertRedirect('/moss/preprints/category/biology?categoryPage=2');
            $this->get("/moss/$address/category/biology/1")->assertMovedPermanently()->assertRedirect('/moss/preprints/category/biology');
        }
        $this->get('/moss/preprints/category/physics')->assertNotFound();

        foreach (['preprints/fullSize', 'preprints/thumbnail', 'catalog/fullSize', 'catalog/thumbnail'] as $address) {
            $this->get("/moss/$address?type=category&id=$biology->id")->assertRedirectContains('/a.png');
            $this->get("/moss/$address?type=category&id=$science->id")->assertNotFound();
        }

        // The small copy is made as soon as somebody asks for it.
        Storage::disk('public')->put("contexts/{$this->server->id}/a.png", UploadedFile::fake()->image('a.png', 2000, 1000)->getContent());
        $this->get("/moss/preprints/fullSize?type=category&id=$biology->id")->assertRedirectContains('/a.png');
        $this->get("/moss/preprints/thumbnail?type=category&id=$biology->id")->assertRedirectContains('/a_t.png');
    }

    public function test_a_list_shows_what_a_reader_wants_to_know_of_a_preprint(): void
    {
        $plants = $this->section('plants');
        $moss = $this->preprint('Moss', '2026-02-01', $plants);
        $first = $moss->currentPublication;
        $current = Publication::factory()->create(['submission_id' => $moss->id, 'section_id' => $plants->id, 'status' => PublicationStatus::Published, 'date_published' => '2026-03-01', 'title' => ['en' => 'Moss'], 'subtitle' => ['en' => 'A handbook'], 'version_major' => 2]);
        $current->update(['keywords' => ['en' => [['name' => 'green']]], 'cover_image' => ['en' => ['name' => 'a.png', 'uploadName' => 'a.png', 'altText' => 'A stone']]]);
        $current->doi()->associate(Doi::create(['context_id' => $this->server->id, 'doi' => '10.1234/moss']))->save();
        $current->categories()->attach($this->category('biology'));
        $moss->update(['current_publication_id' => $current->id]);
        $current->galleys()->create(['label' => 'Elsewhere', 'locale' => 'fr_CA', 'seq' => 1, 'remote_url' => 'https://example.org/moss.pdf']);
        $this->addViews($moss, UsageType::Galley, 3);
        $this->addViews($moss, UsageType::SupplementaryFile, 4);
        $this->addViews($moss, UsageType::Preprint, 100);

        $this->assertTrue($first->isPublished());
        $this->guest();

        foreach (['', '/preprints', '/preprints/section/plants', '/preprints/category/biology', '/search'] as $address) {
            $page = $this->get("/moss$address")->assertOk()
                ->assertSeeInOrder(['alt="A stone"', 'Moss', 'A handbook', 'https://doi.org/10.1234/moss', 'green', 'Downloads: 7', 'Posted 2026-03-01', 'Versions: 2'], false);
            // The results of a search and a category lead to the preprint only.
            in_array($address, ['/preprints/category/biology', '/search'], true)
                ? $page->assertDontSee('Elsewhere')
                : $page->assertSeeText('Elsewhere (French (Canada))');
        }
    }

    /** The link around it needs a name. */
    public function test_a_cover_without_a_text_is_named_after_the_preprint(): void
    {
        $this->preprint('Moss', '2026-02-01')->currentPublication->update(['cover_image' => ['en' => ['uploadName' => 'a.png', 'altText' => '']]]);

        $this->guest()->get('/moss/preprints')->assertOk()->assertSee('alt="Moss"', false);
    }

    public function test_a_list_says_nothing_of_what_a_preprint_does_not_have(): void
    {
        $this->preprint('Moss', '2026-02-01');

        $this->guest()->get('/moss/preprints')->assertOk()->assertSee('Downloads: 0')
            ->assertDontSee('class="cover"', false)->assertDontSee('class="doi"', false)->assertDontSee('class="keywords"', false)->assertDontSee('class="subtitle"', false)->assertDontSee('Versions:');
    }

    public function test_the_home_page_has_the_ten_newest(): void
    {
        $this->category('biology');
        $this->guest()->get('/moss')->assertOk()->assertSee('/preprints/category/biology"', false)->assertDontSee('Latest preprints');

        foreach (range(10, 20) as $day) {
            $this->preprint("Moss of day $day", "2026-02-$day");
        }
        $this->get('/moss')->assertOk()->assertSeeInOrder(['Latest preprints', 'Moss of day 20', 'Moss of day 19', 'Moss of day 11'])->assertDontSee('Moss of day 10');
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $category = $this->category('biology');
        $add = function (string $title) use ($category) {
            $publication = $this->preprint($title, '2026-02-01', $category)->currentPublication;
            $publication->galleys()->create(['label' => 'PDF', 'locale' => 'en', 'seq' => 1, 'remote_url' => 'https://example.org/a.pdf']);
        };
        $addresses = ['/moss', '/moss/preprints', '/moss/preprints/category/biology', '/moss/search'];
        $count = fn (string $address) => count($this->queriesOf(fn () => $this->guest()->get($address)->assertOk()));
        $add('Moss');
        array_map($count, $addresses);
        $one = array_map($count, $addresses);
        $add('Fern');
        $add('Peat');

        $this->assertSame($one, array_map($count, $addresses));
    }

    /** @param list<Submission> $expected */
    private function assertPreprints(array $expected, TestResponse $page): TestResponse
    {
        return $page->assertOk()->assertViewHas('preprints', fn ($preprints) => collect($preprints->items())->pluck('submission_id')->all() === array_column($expected, 'submission_id'));
    }

    private function addViews(Submission $submission, UsageType $type, int $times): void
    {
        SubmissionMetric::factory()->create(['context_id' => $submission->context_id, 'submission_id' => $submission->id, 'assoc_type' => $type, 'metric' => $times]);
    }
}

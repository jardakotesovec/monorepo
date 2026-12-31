<?php

namespace Tests\Feature\Site;

use Pkp\Core\Enums\CategoryOrder;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Galleys\Galley;

final class CategoryPageTest extends PageTestCase
{
    public function test_a_category_has_its_articles_and_its_place_among_the_others(): void
    {
        $science = $this->category('science', ['title' => ['en' => 'Science']]);
        $physics = $this->category('fields', ['title' => ['en' => 'Fields'], 'parent_id' => $science->id]);
        $category = $this->category('optics', [
            'parent_id' => $physics->id, 'title' => ['en' => 'Optics', 'fr_CA' => 'Optique'], 'description' => ['en' => '<p>About <b>light</b><script>x()</script></p>'],
            'image' => ['uploadName' => 'optics.jpg', 'name' => 'o.jpg', 'altText' => 'A lens'],
        ]);
        $this->category('lasers', ['parent_id' => $category->id, 'title' => ['en' => 'Lasers']]);
        $article = $this->article(['title' => ['en' => 'On Light']]);
        $article->categories()->attach($category);
        $this->article(['title' => ['en' => 'Hidden'], 'status' => PublicationStatus::Queued])->categories()->attach($category);
        $this->article(['title' => ['en' => 'Somewhere else']]);
        Galley::factory()->remote()->create(['publication_id' => $article->id]);

        $this->visit('/physics/catalog/category/optics')->assertOk()
            ->assertSee('<title>Optics | Physics Today</title>', false)
            ->assertSeeInOrder(['http://localhost/physics/en/catalog/category/science', 'http://localhost/physics/en/catalog/category/fields', '<h1'], false)
            ->assertSee('<p>About <b>light</b></p>', false)
            ->assertSee("journals/{$this->journal->id}/optics.jpg")
            ->assertSee('alt="A lens"', false)
            ->assertSee('http://localhost/physics/en/catalog/category/lasers')
            ->assertSee('On Light')
            ->assertSee('article-download-button')
            ->assertSee('Showing 1-1 of 1 articles')
            ->assertDontSee('Hidden')
            ->assertDontSee('Somewhere else');
        $this->visit('/physics/fr_CA/catalog/category/optics')->assertOk()->assertSee('Optique');
    }

    public function test_lists_have_the_full_texts_only(): void
    {
        $category = $this->category('optics');
        $article = $this->article(['title' => ['en' => 'On Light']]);
        $article->categories()->attach($category);

        foreach (['Text' => false, 'Measurements' => true] as $label => $isSupplementary) {
            $genre = Genre::factory()->create(['context_id' => $this->journal->id, 'supplementary' => $isSupplementary]);
            $file = SubmissionFile::factory()->create(['submission_id' => $article->submission_id, 'file_stage' => FileStage::Galley, 'genre_id' => $genre->id]);
            Galley::factory()->create(['publication_id' => $article->id, 'label' => $label, 'submission_file_id' => $file->id]);
        }

        foreach (['catalog/category/optics', 'search?dateFromYear=2000'] as $page) {
            $this->visit("/physics/$page")->assertOk()->assertSee('On Light')->assertSee('Text')->assertDontSee('Measurements');
        }

        $this->visit("/physics/article/view/$article->submission_id")->assertOk()->assertSee('Measurements');
    }

    public function test_an_empty_category_leads_to_the_archive(): void
    {
        $this->category('empty');

        $this->visit('/physics/catalog/category/empty')->assertOk()
            ->assertSee(__('catalog.category.noItems'))
            ->assertSee('page-category-empty-button" href="http://localhost/physics/en/issue/archive"', false);
        $this->visit('/physics/catalog/category/unknown')->assertNotFound();
        $this->visit('/physics/en/catalog/category/Empty')->assertRedirect('http://localhost/physics/en/catalog/category/empty');
        $this->visit('/physics/catalog')->assertNotFound();
        Category::factory()->create(['path' => 'theirs']);
        $this->visit('/physics/catalog/category/theirs')->assertNotFound();
    }

    public function test_long_categories_have_pages_in_the_chosen_order(): void
    {
        $this->journal->update(['items_per_page' => 2]);
        $category = $this->category('optics', ['sort_option' => CategoryOrder::TitleAsc]);
        foreach (['Cherry', 'Apple', 'Banana'] as $title) {
            $this->article(['title' => ['en' => $title]])->categories()->attach($category);
        }

        $this->visit('/physics/catalog/category/optics')->assertOk()->assertSeeInOrder(['Apple', 'Banana', 'categoryPage=2'])->assertDontSee('Cherry');
        $this->visit('/physics/catalog/category/optics?categoryPage=2')->assertOk()->assertSee('Cherry')
            ->assertSee('<link rel="canonical" href="http://localhost/physics/en/catalog/category/optics?categoryPage=2">', false);
        $this->visit('/physics/catalog/category/optics?categoryPage=3')->assertNotFound();
        $this->visit('/physics/catalog/category/optics?categoryPage[]=3')->assertOk();
    }

    public function test_earlier_addresses_of_images_still_work(): void
    {
        $with = $this->category('with', ['image' => ['uploadName' => 'image.png', 'name' => 'x.png']]);
        $without = $this->category('without');

        foreach (['fullSize', 'thumbnail'] as $page) {
            $this->visit("/physics/catalog/$page?type=category&id=$with->id")->assertRedirectContains("/journals/{$this->journal->id}/image.png");
            $this->visit("/physics/catalog/$page?type=category&id=$without->id")->assertNotFound();
            $this->visit("/physics/catalog/$page?type=series&id=$with->id")->assertNotFound();
            $this->visit("/physics/catalog/$page")->assertNotFound();
        }
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $category = $this->category('optics');
        $add = function () use ($category) {
            $article = $this->article();
            $article->categories()->attach($category);
            Contributor::factory()->count(2)->for($article)->create();
            Galley::factory()->count(2)->create(['publication_id' => $article->id]);
            $this->category(fake()->unique()->slug(2), ['parent_id' => $category->id]);
        };

        $add();
        $this->queriesFor('/physics/catalog/category/optics');
        $before = $this->queriesFor('/physics/catalog/category/optics');
        array_map($add, range(1, 4));

        $this->assertSame($before, $this->queriesFor('/physics/catalog/category/optics'));
        $this->assertLessThan(40, $before);
    }

    /** @param array<string, mixed> $attributes */
    private function category(string $path, array $attributes = []): Category
    {
        return Category::factory()->for($this->journal)->create(['path' => $path, ...$attributes]);
    }
}

<?php

namespace Tests\Feature\Site;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Search\SearchForm;
use Pkp\Core\Search\SearchQuery;
use Pkp\Core\Support\Term;
use Pkp\Galleys\Galley;

/** What the engine finds is tested in Business\SearchTest. */
final class SearchPageTest extends PageTestCase
{
    public function test_it_begins_with_an_empty_form(): void
    {
        $this->article(['date_published' => '2021-05-01', 'title' => ['en' => 'Not asked for']]);
        $this->article(['date_published' => '2024-05-01']);

        $this->visit('/physics/search')->assertOk()
            ->assertSee('<title>Search | Physics Today</title>', false)
            ->assertSee('action="http://localhost/physics/en/search"', false)
            ->assertSee('http://localhost/physics/en/issue/archive')
            ->assertSee('<option value="2021"', false)->assertSee('<option value="2023"', false)->assertDontSee('<option value="2020"', false)
            ->assertDontSee('Not asked for')
            ->assertDontSee('noindex');
    }

    public function test_it_lists_what_was_found(): void
    {
        $this->article(['title' => ['en' => 'Turtles today'], 'date_published' => '2024-05-01']);
        $this->article(['title' => ['en' => 'Turtles tomorrow'], 'status' => PublicationStatus::Queued]);
        $this->article(['title' => ['en' => 'Birds'], 'date_published' => '2023-05-01']);

        $this->visit('/physics/search?dateFromYear=2024')->assertOk()
            ->assertSee(__('search.searchResults.foundSingle'))
            ->assertSee('Turtles today')
            ->assertSee('<option value="2024" selected', false)
            ->assertSee('<meta name="robots" content="noindex">', false)
            ->assertDontSee('Turtles tomorrow')
            ->assertDontSee('Birds')
            // Screen readers say at once what was found.
            ->assertSee('<span class="page-search-showing-text" role="alert">', false);
        $this->visit('/physics/search?dateToYear=2024')->assertOk()->assertSee('2 Results')->assertSeeInOrder(['Turtles today', 'Birds']);
        $this->visit('/physics/search?query='.urlencode('<b>x</b>"'))->assertOk()
            ->assertSee('No matches were found for the phrase <strong>&lt;b&gt;x&lt;/b&gt;&#34;</strong>', false)
            ->assertSee('value="&lt;b&gt;x&lt;/b&gt;&quot;"', false);
        $this->visit('/physics/search?dateFromYear=2090')->assertOk()->assertSee(__('search.noResults'));
    }

    public function test_results_have_pages_that_keep_the_question(): void
    {
        $this->journal->update(['items_per_page' => 2]);
        foreach ([2021, 2022, 2023] as $year) {
            $this->article(['title' => ['en' => "Of $year"], 'date_published' => "$year-05-01"]);
        }

        $this->visit('/physics/search?dateFromYear=2020&sort=publicationDate&nonsense=1')->assertOk()
            ->assertSeeInOrder(['Of 2021', 'Of 2022'])
            ->assertSee('http://localhost/physics/en/search?dateFromYear=2020&amp;sort=publicationDate&amp;searchPage=2', false);
        $this->visit('/physics/search?dateFromYear=2020&sort=publicationDate&searchPage=2')->assertOk()->assertSee('Of 2023')->assertSee('Showing 3-3');
        $this->visit('/physics/search?dateFromYear=2020&searchPage=3')->assertNotFound();
    }

    public function test_sections_and_categories_can_be_chosen(): void
    {
        $chosen = Category::factory()->for($this->journal)->create(['title' => ['en' => 'Optics']]);
        Category::factory()->for($this->journal)->create(['title' => ['en' => 'Lasers']]);
        $this->article(['title' => ['en' => 'Light']])->categories()->attach($chosen);
        $this->article(['title' => ['en' => 'Sound']]);

        $this->visit("/physics/search?categoryIds[]=$chosen->id")->assertOk()
            ->assertSee('Light')->assertDontSee('Sound')->assertSee('Lasers')
            ->assertSee("name=\"categoryIds[]\" value=\"$chosen->id\" checked", false);
        $foreign = Category::factory()->create();
        $this->visit("/physics/search?categoryIds[]=$foreign->id")->assertOk()->assertDontSee('Light')->assertDontSee('noindex');
        $this->visit("/physics/search?categoryIds=$chosen->id")->assertOk()->assertSee('Light')->assertDontSee('Sound');
    }

    public function test_conditions_without_a_field_are_shown_and_can_be_removed(): void
    {
        $this->article(['title' => ['en' => 'Forests'], 'keywords' => ['en' => [new Term('Ecology')]]]);
        $this->article(['title' => ['en' => 'Bridges']]);

        $this->visit('/physics/search?keywords[]=Ecology&dateToYear=2090')->assertOk()
            ->assertSee('Forests')->assertDontSee('Bridges')
            ->assertSee('name="keywords[]" value="Ecology"', false)
            ->assertSee('href="http://localhost/physics/en/search?dateToYear=2090" class="search-form-condition-remove"', false);
    }

    public function test_the_site_searches_all_journals_that_publish(): void
    {
        $chemistry = Journal::factory()->create(['path' => 'chemistry', 'name' => ['en' => 'Chemistry Letters']]);
        $closed = Journal::factory()->create(['name' => ['en' => 'Closed'], 'enabled' => false]);
        $elsewhere = Journal::factory()->create(['name' => ['en' => 'Elsewhere'], 'publishing_mode' => PublishingMode::None]);
        $this->article(['title' => ['en' => 'Quarks']]);
        foreach ([[$chemistry, 'Acids'], [$closed, 'Secrets'], [$elsewhere, 'Away']] as [$journal, $title]) {
            $this->article(['title' => ['en' => $title]], $journal);
        }

        $this->visit('/index/search?dateFromYear=2020')->assertOk()
            ->assertSee('Quarks')->assertSee('Acids')->assertSee('Chemistry Letters')
            ->assertDontSee('Secrets')->assertDontSee('Closed')->assertDontSee('Away')->assertDontSee('Elsewhere');
        $this->visit("/index/search?dateFromYear=2020&searchContext=$chemistry->id")->assertOk()
            ->assertSee('Acids')->assertDontSee('Quarks')->assertSee("value=\"$chemistry->id\" selected", false);
        $this->visit("/index/search?dateFromYear=2020&searchContext=$closed->id")->assertOk()->assertDontSee('Secrets');
        $this->visit("/index/search?searchContext=$chemistry->id")->assertOk()->assertDontSee('Acids');
    }

    public function test_earlier_addresses_lead_here(): void
    {
        $this->visit('/physics/search/search?query=light&dateFromYear=2020')->assertRedirect('http://localhost/physics/en/search?dateFromYear=2020&query=light');
        $this->visit('/physics/search/index')->assertRedirect('http://localhost/physics/en/search');
        $this->visit('/index/search/index?query=a')->assertRedirect('http://localhost/index/search?query=a');
    }

    public function test_a_journal_that_publishes_elsewhere_has_no_search_but_can_have_its_own_page(): void
    {
        $this->journal->update(['publishing_mode' => PublishingMode::None]);
        $this->visit('/physics/search')->assertForbidden();

        NavigationMenuItem::factory()->for($this->journal)->create(['path' => 'search', 'title' => ['en' => 'Find us'], 'content' => ['en' => '<p>Elsewhere</p>']]);
        $this->visit('/physics/search')->assertOk()->assertSee('<p>Elsewhere</p>', false);
    }

    /** @return array<string, array{string, array<string, mixed>}> */
    public static function questions(): array
    {
        return [
            'three fields' => ['dateFromYear=2024&dateFromMonth=2&dateFromDay=3', ['from' => '2024-02-03']],
            'one field' => ['dateFrom=2024-02-03&dateTo=2024-12-31', ['from' => '2024-02-03', 'to' => '2024-12-31']],
            'a year' => ['dateFromYear=2024&dateToYear=2024', ['from' => '2024-01-01', 'to' => '2024-12-31']],
            'a month' => ['dateFromYear=2024&dateFromMonth=2&dateToYear=2024&dateToMonth=2', ['from' => '2024-02-01', 'to' => '2024-02-29']],
            'a day that does not exist' => ['dateToYear=2023&dateToMonth=02&dateToDay=31', ['to' => '2023-02-28']],
            'a month without a year' => ['dateFromMonth=2&dateFromDay=2', []],
            'nonsense' => ['dateFrom=x&dateToYear=99999&sectionIds[]=x&sectionIds[]=0&categoryIds=99999999999&query[]=a&sort=evil&keywords[a][b]=c', []],
            'order of 3.6' => ['orderBy=datePublished&orderDir=asc', ['sort' => 'publicationDate']],
            'order of 3.6, by default the last first' => ['orderBy=title', ['sort' => '-title']],
            'authors' => ['authors=Silva', ['author' => 'Silva']],
            'texts' => ['query=+a+&title=b&abstract=c&body=d&author=e', ['text' => 'a', 'title' => 'b', 'abstract' => 'c', 'body' => 'd', 'author' => 'e']],
            'lists' => ['keywords[]=a&keywords[]=b&subjects=c&funders[]=&reviewers[]=0', ['keywords' => ['a', 'b'], 'subjects' => ['c'], 'reviewers' => ['0']]],
            'ids' => ['sectionIds[]=3&sectionIds[]=3&categoryIds[]=4', ['sectionIds' => [3], 'categoryIds' => [4]]],
        ];
    }

    /** @param array<string, mixed> $expected what is not the default */
    #[DataProvider('questions')]
    public function test_it_understands_addresses(string $address, array $expected): void
    {
        $form = SearchForm::of(Request::create("/search?$address"));
        $query = get_object_vars($form->toQuery(null));
        $query['from'] = $query['from']?->toDateString();
        $query['to'] = $query['to']?->toDateString();

        $this->assertSame($expected, array_filter($query, fn ($value, $name) => $value !== null && $value !== [] && ! ($name === 'sort' && $value === 'relevance'), ARRAY_FILTER_USE_BOTH));
        // Its own address means the same.
        $this->assertEquals($form, SearchForm::of(Request::create('/search?'.http_build_query($form->parameters()))));
    }

    public function test_an_engine_that_is_behind_reveals_nothing(): void
    {
        $gone = $this->article(['title' => ['en' => 'Withdrawn'], 'status' => PublicationStatus::Queued]);
        $this->mock(SearchEngine::class)->shouldReceive('search')->andReturnUsing(
            fn (SearchQuery $query, int $page, int $perPage) => new LengthAwarePaginator([$gone->submission_id, 999999], 2, $perPage, $page),
        );

        $this->visit('/physics/search?query=x')->assertOk()->assertDontSee('Withdrawn');
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $add = function (?Journal $journal = null) {
            $article = $this->article([], $journal);
            Contributor::factory()->count(2)->for($article)->create();
            Galley::factory()->count(2)->create(['publication_id' => $article->id]);
        };

        $add();
        $add(Journal::factory()->create());
        $this->queriesFor('/index/search?dateFromYear=2020');
        $this->queriesFor('/physics/search?dateFromYear=2020');
        $before = [$this->queriesFor('/index/search?dateFromYear=2020'), $this->queriesFor('/physics/search?dateFromYear=2020')];
        foreach (range(1, 4) as $_) {
            $add();
        }

        $this->assertSame($before, [$this->queriesFor('/index/search?dateFromYear=2020'), $this->queriesFor('/physics/search?dateFromYear=2020')]);
        $this->assertLessThan(45, max($before));
    }
}

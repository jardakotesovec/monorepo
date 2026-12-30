<?php

namespace Tests\Feature\Content;

use App\Models\Issue;
use App\Queries\Articles;
use App\Queries\IssueContents;
use App\Queries\IssueList;
use Closure;
use Pkp\Core\Enums\CategoryOrder;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Queries\AnnouncementList;
use Pkp\Core\Queries\WorkPage;
use Pkp\Galleys\Galley;

final class ReaderQueriesTest extends ContentTestCase
{
    private Issue $issue;

    protected function setUp(): void
    {
        parent::setUp();
        $this->issue = Issue::factory()->for($this->journal)->create(['published' => true, 'date_published' => now()]);
    }

    public function test_the_archive_has_published_issues_only(): void
    {
        Issue::factory()->for($this->journal)->create(['published' => false]);
        Issue::factory()->create(['published' => true]);
        $this->article($this->issue);

        $archive = app(IssueList::class)->of($this->journal, published: true)->paginate($this->journal->items_per_page);
        $this->assertSame([$this->issue->id], $archive->pluck('issue_id')->all());
    }

    public function test_an_issue_shows_scheduled_articles_in_a_preview_only(): void
    {
        $published = $this->article($this->issue);
        $scheduled = $this->article($this->issue, PublicationStatus::Scheduled);
        $this->article($this->issue, PublicationStatus::Queued);

        $ids = fn (bool $preview) => app(IssueContents::class)->forReaders($this->issue, $preview)->flatMap->articles->pluck('publication_id')->sort()->values()->all();
        $this->assertSame([$published->id], $ids(false));
        $this->assertSame([$published->id, $scheduled->id], $ids(true));
    }

    public function test_an_article_is_found_by_id_and_by_path(): void
    {
        $current = $this->article($this->issue, attributes: ['url_path' => 'rivers']);
        $old = $this->version($current, ['url_path' => 'streams', 'version_major' => 0]);
        $foreign = Publication::factory()->create();
        $find = fn (string $address, ?int $version = null) => app(Articles::class)->find($this->journal, $address, $version)?->id;

        $this->assertSame($current->id, $find((string) $current->submission_id));
        $this->assertSame($current->id, $find('rivers'));
        $this->assertSame($current->id, $find('streams'));
        $this->assertSame($old->id, $find('rivers', $old->id));
        $this->assertNull($find('rivers', $foreign->id));
        $this->assertNull($find((string) $foreign->submission_id));
        $this->assertNull($find('nothing'));
        $this->assertNull($find('99999999999999999999'));
    }

    public function test_the_page_of_an_article(): void
    {
        $current = $this->article($this->issue, attributes: ['url_path' => 'rivers', 'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 2, 'version_minor' => 0, 'date_published' => '2026-03-01']);
        $old = $this->version($current, ['version_major' => 1, 'date_published' => '2025-03-01', 'doi_id' => Doi::factory()->for($this->journal)->create()->id]);
        $draft = $this->version($current, ['version_major' => 3, 'status' => PublicationStatus::Queued, 'date_published' => '2020-01-01']);
        UserComment::factory()->approved()->count(2)->create(['publication_id' => $old->id]);
        UserComment::factory()->create(['publication_id' => $old->id]);

        $page = $this->page($current);
        $this->assertTrue($page->isCurrent());
        $this->assertSame('rivers', $page->address());
        $this->assertSame([$current->id, $old->id], $page->versions->pluck('publication_id')->all());
        $this->assertSame([0, 2], $page->versions->pluck('user_comments_count')->all());
        $this->assertSame('2025-03-01', $page->firstPublished?->format('Y-m-d'));
        $this->assertSame($old->doi_id, $page->doi?->id, 'All versions share a DOI.');
        $this->assertTrue($this->page($old)->isOutdated());
        $this->assertFalse($this->page($draft)->isOutdated());

        $this->journal->update(['doi_versioning' => true]);
        $this->assertNull($this->page($current)->doi);
    }

    public function test_an_article_ahead_of_its_issue_does_not_name_it(): void
    {
        $future = Issue::factory()->for($this->journal)->create(['published' => false]);

        $this->assertNull(Articles::issueOf($this->page($this->article($future))->publication));
        $this->assertTrue(Articles::issueOf($this->page($this->article($future, PublicationStatus::Scheduled))->publication)?->is($future));
    }

    public function test_the_text_of_an_article_is_without_its_data(): void
    {
        $article = $this->article($this->issue);
        $main = $this->galley($article);
        $remote = Galley::factory()->remote()->create(['publication_id' => $article->id]);
        $this->galley($article, ['supplementary' => true]);
        $this->galley($article, ['dependent' => true]);
        Galley::factory()->create(['publication_id' => $article->id, 'submission_file_id' => null]);

        $this->assertEqualsCanonicalizing([$main->id, $remote->id], Articles::textsOf($this->page($article)->publication)->pluck('galley_id')->all());
    }

    public function test_a_category_has_the_order_that_was_chosen(): void
    {
        $category = Category::factory()->for($this->journal)->create();
        $articles = collect([['Banana', '2026-01-02'], ['apple', '2026-01-01'], ['Cherry', '2026-01-03']])->map(function (array $of) use ($category) {
            $article = $this->article($this->issue, attributes: ['title' => ['en' => $of[0]], 'date_published' => $of[1]]);
            $article->categories()->attach($category);

            return $article;
        });
        $this->article($this->issue);
        $this->article($this->issue, PublicationStatus::Queued)->categories()->attach($category);
        // Only an older version is in the category.
        $this->version($this->article($this->issue), [])->categories()->attach($category);
        [$banana, $apple, $cherry] = $articles->pluck('publication_id')->all();

        foreach ([
            CategoryOrder::PublicationDateDesc->value => [$cherry, $banana, $apple], CategoryOrder::PublicationDateAsc->value => [$apple, $banana, $cherry],
            CategoryOrder::TitleAsc->value => [$apple, $banana, $cherry], CategoryOrder::TitleDesc->value => [$cherry, $banana, $apple],
        ] as $option => $expected) {
            $category->update(['sort_option' => CategoryOrder::from($option)]);
            $this->assertSame($expected, app(Articles::class)->inCategory($category)->pluck('publication_id')->all(), $option);
        }
        $this->assertCount(5, app(Articles::class)->latest($this->journal)->get());
    }

    public function test_readers_see_current_announcements(): void
    {
        $this->travelTo('2026-05-05 15:00');
        $shown = Announcement::factory()->for($this->journal)->create(['date_posted' => '2026-05-01', 'date_expire' => '2026-05-05']);
        Announcement::factory()->for($this->journal)->create(['date_posted' => '2026-05-01', 'date_expire' => '2026-05-04']);
        Announcement::factory()->for($this->journal)->create(['date_posted' => '2026-05-06']);

        $this->assertSame([$shown->id], app(AnnouncementList::class)->forReaders($this->journal)->pluck('announcement_id')->all());
    }

    public function test_the_number_of_queries_does_not_depend_on_the_length(): void
    {
        $article = $this->article($this->issue);
        $category = Category::factory()->for($this->journal)->create();
        $fill = function (Publication $article) use ($category) {
            Contributor::factory()->count(2)->create(['publication_id' => $article->id]);
            Citation::factory()->count(2)->create(['publication_id' => $article->id]);
            $this->galley($article);
            $this->galley($article, ['supplementary' => true]);
            $article->categories()->syncWithoutDetaching($category);
        };
        $fill($article);

        $reads = [
            'issue' => fn () => app(IssueContents::class)->forReaders($this->issue->fresh())->flatMap->articles->each(function (Publication $article) {
                [$article->fullTitle(), $article->authorsShort(), $article->section->title->best(), $article->issue->id, $article->submission->context->path];
                $article->galleys->each(fn (Galley $galley) => [$galley->isListed(), $galley->isSupplementary()]);
            }),
            'archive' => fn () => app(IssueList::class)->of($this->journal, published: true)->paginate(10),
            'category' => fn () => app(Articles::class)->inCategory($category->fresh())->get()->each(fn (Publication $article) => [$article->section->title->best(), $article->authorsShort(), $article->issue?->year]),
            'article' => function () use ($article) {
                $page = $this->page($article);
                $page->publication->contributors->each(fn (Contributor $contributor) => [$contributor->name(), $contributor->affiliations->count(), $contributor->roles->count(), $contributor->creditRoles->count()]);
                [$page->publication->keywords, $page->publication->citations->count(), $page->address(), $page->versions->each->versionName()];
            },
        ];
        $count = fn () => array_map(fn (Closure $read) => count($this->queriesOf($read)), $reads);

        $count();
        $before = $count();
        foreach (range(1, 2) as $_) {
            $fill($article);
            $this->version($article, []);
            $fill($this->article($this->issue, attributes: ['section_id' => Section::factory()->for($this->journal)->create()->id]));
            Issue::factory()->for($this->journal)->create(['published' => true, 'date_published' => now()]);
        }

        $this->assertSame($before, $count());
    }

    private function page(Publication $publication): WorkPage
    {
        return app(Articles::class)->page(app(Articles::class)->find($this->journal->fresh(), (string) $publication->submission_id, $publication->id));
    }

    /** @param array<string, mixed> $attributes */
    private function version(Publication $current, array $attributes): Publication
    {
        return Publication::factory()->create([
            'submission_id' => $current->submission_id, 'section_id' => $current->section_id, 'version_stage' => VersionStage::VersionOfRecord,
            'status' => PublicationStatus::Published, 'date_published' => now(), ...$attributes,
        ]);
    }

    /** @param array<string, bool> $genre */
    private function galley(Publication $article, array $genre = []): Galley
    {
        $file = SubmissionFile::factory()->create([
            'submission_id' => $article->submission_id,
            'genre_id' => Genre::factory()->create(['context_id' => $this->journal->id, 'supplementary' => false, 'dependent' => false, ...$genre])->id,
        ]);

        return Galley::factory()->create(['publication_id' => $article->id, 'submission_file_id' => $file->id]);
    }
}

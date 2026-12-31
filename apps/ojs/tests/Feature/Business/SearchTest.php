<?php

namespace Tests\Feature\Business;

use App\Enums\IssueAccess;
use App\Enums\PublicationAccess;
use App\Models\Issue;
use App\Payments\Access;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Events\PublicationChanged;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Events\SubmissionFileAdded;
use Pkp\Core\Events\SubmissionFileRevised;
use Pkp\Core\Jobs\UpdateSearchIndex;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Search\BooleanQuery;
use Pkp\Core\Search\TextExtraction;
use Pkp\Core\Support\SearchPhrase;
use Pkp\Core\Support\Term;
use Pkp\Core\Testing\FillsSearchIndex;
use Pkp\Galleys\Galley;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SearchTest extends TestCase
{
    use FillsSearchIndex;
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Storage::fake('local');
        $this->journal = Journal::factory()->create(['publishing_mode' => PublishingMode::OpenAccess, 'name' => ['en' => 'Journal of X']]);
        $this->url = "/api/v2/journals/{$this->journal->path}/search";
    }

    public function test_words_anywhere_and_the_best_match_first(): void
    {
        $abstract = $this->publish('Fish', ['abstract' => ['en' => '<p>About <b>turtles</b>.</p><p>Second</p>']]);
        $title = $this->publish('Turtles in the wild');
        $author = $this->publish('Birds');
        Contributor::factory()->for($author)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Turtles'], 'preferred_public_name' => ['en' => 'A. T.']]);
        $body = $this->publish('Frogs');
        $this->addGalley($body, 'text/plain', 'A long text about turtles.');
        $link = $this->publish('Newts');
        $this->addGalley($link, 'text/plain', 'More about turtles.');
        $link->galleys()->update(['remote_url' => 'https://example.org/newts']);
        $this->publish('Something else');
        $this->fillSearchIndex();

        $this->assertSame([$author->submission_id, $title->submission_id, $abstract->submission_id, $body->submission_id], $this->find('query=turtles'));
        $this->assertSame([$title->submission_id], $this->find('query=wild turtles'));
        $this->assertSame([$title->submission_id], $this->find('query='.urlencode('"in the wild"')));
        $this->assertSame([], $this->find('query=turtles crocodiles'));
        $this->assertSame([$abstract->submission_id], $this->find('abstract=turtles'));
        $this->assertSame([$title->submission_id], $this->find('title=turtles'));
        $this->assertSame([$body->submission_id], $this->find('body=turtles'));
        $this->assertSame([$author->submission_id], $this->find('author=ada'));
        // Signs that mean something to a database.
        $this->assertSame([], $this->find('query='.urlencode("+*('@%\"~<>")));
        $this->assertCount(6, $this->find('query='));
    }

    public function test_joined_words_and_those_apart_find_each_other(): void
    {
        $joined = $this->publish('A harbour-children survey');
        $apart = $this->publish('The children of the harbour');
        $address = $this->publish('About', ['abstract' => ['en' => 'See archive.org']]);
        $this->publish('The harbour');
        $this->fillSearchIndex();

        foreach (['harbour-children', 'harbour.children', 'harbour children'] as $text) {
            $this->assertEqualsCanonicalizing([$joined->submission_id, $apart->submission_id], $this->find('query='.urlencode($text)), $text);
        }
        $this->assertSame([$address->submission_id], $this->find('query=archive.org'));
    }

    public function test_or_is_a_word_like_any_other(): void
    {
        $both = $this->publish('The whales and dolphins of the bay');
        $this->publish('The whales');
        $this->publish('Dolphins');
        $wellKnown = $this->publish('Well known, or ill');
        $this->publish('Well known');
        $this->fillSearchIndex();

        foreach (['whales or dolphins', 'whales OR dolphins', 'or whales, or: dolphins or', '"whales" or dolphins'] as $text) {
            $this->assertSame([$both->submission_id], $this->find('query='.urlencode($text)), $text);
        }
        $this->assertSame([$wellKnown->submission_id], $this->find('query=known-or-ill'));
        $this->assertSame([], $this->find('query=or'));
    }

    public function test_keywords_and_subjects_are_found(): void
    {
        $keyword = $this->publish('First', ['keywords' => ['en' => [new Term('Seagrass')], 'fr_CA' => [new Term('Zostère')]]]);
        $subject = $this->publish('Second', ['subjects' => ['en' => [new Term('Oceanography')]]]);
        $this->fillSearchIndex();

        $this->assertSame([$keyword->submission_id], $this->find('query=seagrass'));
        $this->assertSame([$keyword->submission_id], $this->find('query='.urlencode('zostère')));
        $this->assertSame([$subject->submission_id], $this->find('query=oceanography'));
        $this->assertSame([], $this->find('title=seagrass'));
    }

    public function test_only_what_is_public(): void
    {
        $article = $this->publish('Turtles today');
        Publication::factory()->for($article->submission)->create(['title' => ['en' => 'Turtles tomorrow'], 'status' => PublicationStatus::Queued]);
        Submission::factory()->for($this->journal)->create()->currentPublication->update(['title' => ['en' => 'Turtles in review']]);
        $this->fillSearchIndex();

        $this->assertSame([$article->submission_id], $this->find('query=turtles'));
        $this->assertSame([], $this->find('query=tomorrow'));

        // Before the index is updated.
        $article->update(['status' => PublicationStatus::Queued]);
        $this->assertSame([], $this->find('query=turtles'));
    }

    public function test_filters(): void
    {
        $first = $this->publish('First', ['date_published' => '2025-01-31', 'keywords' => ['en' => [new Term('Ecology')]]]);
        $second = $this->publish('Second', ['date_published' => '2025-02-01', 'subjects' => ['en' => [new Term('Law')]]]);
        $first->categories()->attach($category = Category::factory()->for($this->journal)->create());
        Funder::factory()->for($second->submission)->create(['name' => ['en' => 'Science Foundation']]);
        $foreign = $this->publish('Elsewhere', [], Journal::factory()->create());

        $this->assertSame([$second->submission_id, $first->submission_id], $this->find(''));
        $this->assertSame([$first->submission_id], $this->find('publishedUntil=2025-01-31'));
        $this->assertSame([$second->submission_id], $this->find('publishedFrom=2025-02-01'));
        $this->assertSame([$first->submission_id], $this->find("sectionIds[]=$first->section_id&sectionIds[]=$foreign->section_id"));
        $this->assertSame([$first->submission_id], $this->find("categoryIds[]=$category->id"));
        $this->assertSame([$first->submission_id], $this->find('keywords[]=Ecology'));
        $this->assertSame([$second->submission_id], $this->find('subjects[]=Law'));
        $this->assertSame([$second->submission_id], $this->find('funders[]=Science Foundation'));
        $this->assertSame([$first->submission_id, $second->submission_id], $this->find('sort=title'));
        $this->assertSame([$first->submission_id, $second->submission_id], $this->find('sort=publicationDate'));
        $this->assertSame([$first->submission_id], $this->find('page=2&perPage=1'));
        $this->getJson("$this->url?sort=password")->assertUnprocessable();
        $this->getJson("$this->url?page=x")->assertUnprocessable();
        $this->getJson("$this->url?publishedUntil=2025")->assertUnprocessable();
    }

    public function test_a_reviewer_is_only_found_if_everybody_can_know_them(): void
    {
        $reviewer = User::factory()->create(['given_name' => ['en' => 'Grace'], 'family_name' => ['en' => 'Hopper']]);
        $open = $this->publish('Open');
        $review = fn (Publication $article, array $attributes) => ReviewAssignment::factory()
            ->for(ReviewRound::factory()->create(['submission_id' => $article->submission_id, 'publication_id' => $article->id]))
            ->create([
                'reviewer_id' => $reviewer->id, 'review_method' => ReviewMethod::Open, 'date_completed' => now(), 'date_considered' => now(),
                'considered' => ReviewConsideration::Considered, 'is_review_publicly_visible' => true, ...$attributes,
            ]);
        $review($open, []);
        $review($this->publish('Anonymous'), ['review_method' => ReviewMethod::Anonymous]);
        $review($this->publish('Double-anonymous'), ['review_method' => ReviewMethod::DoubleAnonymous]);
        $review($this->publish('Private'), ['is_review_publicly_visible' => false]);
        $review($this->publish('Unfinished'), ['date_completed' => null]);

        $this->assertSame([$open->submission_id], $this->find('reviewers[]=Grace Hopper'));
        $this->assertSame([], $this->find('reviewers[]=Grace Kelly'));
    }

    public function test_many_words_do_not_make_an_endless_query(): void
    {
        DB::enableQueryLog();
        $this->find(http_build_query(['reviewers' => array_fill(0, 20, implode(' ', range(100, 160)))]));

        foreach (DB::getQueryLog() as $query) {
            $this->assertLessThan(1000, count($query['bindings']));
        }

        $this->assertSame(['a', 'b'], SearchPhrase::words(' a  b a'));
    }

    public function test_a_result_tells_what_readers_get(): void
    {
        $this->journal->forceFill(['publishing_mode' => PublishingMode::Subscription])->save();
        $article = $this->publish('Turtles', ['issue_id' => Issue::factory()->published()->for($this->journal)->create(['access_status' => IssueAccess::Subscription])->id]);
        Contributor::factory()->for($article)->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]);
        Contributor::factory()->for($article)->create(['include_in_browse' => false]);
        $galley = Galley::factory()->for($article)->create(['label' => 'PDF']);

        $this->getJson($this->url)->assertOk()->assertJson(['data' => [[
            'submissionId' => $article->submission_id, 'title' => ['en' => 'Turtles'], 'authors' => ['Ada Lovelace'], 'journal' => ['name' => ['en' => 'Journal of X']],
            'issue' => ['id' => $article->issue_id], 'galleys' => [['id' => $galley->id, 'label' => 'PDF']], 'access' => ['isGranted' => false, 'reason' => 'subscriptionRequired'],
        ]], 'meta' => ['total' => 1]]);
        // Where a text on another site is belongs to what has to be paid.
        $galley->update(['remote_url' => 'https://example.org/text.pdf']);
        $this->getJson($this->url)->assertJsonPath('data.0.galleys.0.remoteUrl', null);
        $article->update(['access_status' => PublicationAccess::Open]);
        $this->getJson($this->url)->assertJsonPath('data.0.galleys.0.remoteUrl', 'https://example.org/text.pdf');
        $article->section->update(['hide_author' => true]);
        $this->getJson($this->url)->assertJsonPath('data.0.authors', []);
    }

    public function test_the_whole_site(): void
    {
        $here = $this->publish('Here');
        $there = $this->publish('There', [], Journal::factory()->create());
        $this->publish('Offline', [], Journal::factory()->create(['enabled' => false]));
        $this->publish('Kept', [], Journal::factory()->create(['publishing_mode' => PublishingMode::None]));
        $closed = $this->publish('Closed', [], Journal::factory()->create(['path' => 'closed', 'restrict_site_access' => true]));

        $ids = array_column($this->getJson('/api/v2/search')->assertOk()->json('data'), 'submissionId');
        $this->assertEqualsCanonicalizing([$here->submission_id, $there->submission_id], $ids);

        // The journal itself can be searched by those who sign in.
        $this->getJson('/api/v2/journals/closed/search')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/v2/journals/closed/search')->assertOk()->assertJsonPath('data.0.submissionId', $closed->submission_id);

        $this->journal->forceFill(['enabled' => false])->save();
        $this->getJson($this->url)->assertForbidden();
        $this->journal->forceFill(['enabled' => true, 'publishing_mode' => PublishingMode::None])->save();
        $this->getJson($this->url)->assertNotFound();
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $count = function () {
            app(Access::class)->forget();

            return count($this->queriesOf(fn () => $this->getJson($this->url)->assertOk()));
        };
        $this->publish('A');
        $count();
        $few = $count();
        $this->publish('B');
        $this->publish('C');

        $this->assertSame($few, $count());
    }

    public function test_the_index_follows_the_article(): void
    {
        $article = $this->publish('Old name');
        UpdateSearchIndex::dispatchSync($article->submission_id);
        $this->assertDatabaseHas('submissions_fulltext', ['publication_id' => $article->id, 'title' => 'Old name']);

        $article->update(['title' => ['en' => 'New name']]);
        event(new PublicationChanged($article, null));
        $this->assertDatabaseHas('submissions_fulltext', ['publication_id' => $article->id, 'title' => 'New name']);

        $article->update(['status' => PublicationStatus::Queued]);
        event(new PublicationUnpublished($article, PublicationStatus::Published, true, null));
        $this->assertDatabaseCount('submissions_fulltext', 0);
    }

    public function test_only_files_of_galleys_change_the_index(): void
    {
        Queue::fake();
        $article = $this->publish('Article');

        event(new SubmissionFileRevised(SubmissionFile::factory()->for($article->submission)->inStage(FileStage::ReviewFile)->create(), null));
        Queue::assertNothingPushed();
        event(new SubmissionFileRevised(SubmissionFile::factory()->for($article->submission)->inStage(FileStage::Galley)->create(), null));
        Queue::assertPushed(UpdateSearchIndex::class, 1);
        event(new SubmissionFileAdded(SubmissionFile::factory()->for($this->publish('Another')->submission)->inStage(FileStage::Galley)->create(), null));
        Queue::assertPushed(UpdateSearchIndex::class, 2);
    }

    public function test_the_index_is_rebuilt(): void
    {
        $article = $this->publish('Article');
        $elsewhere = $this->publish('Elsewhere', [], Journal::factory()->create());

        $this->artisan('ojs:search:rebuild', ['context' => $this->journal->path])->assertSuccessful();
        $this->assertDatabaseHas('submissions_fulltext', ['publication_id' => $article->id]);
        $this->assertDatabaseMissing('submissions_fulltext', ['publication_id' => $elsewhere->id]);
        $this->artisan('ojs:search:rebuild', ['context' => 'nothing'])->assertExitCode(2);
    }

    public function test_text_is_taken_out_of_files(): void
    {
        $extract = function (string $content, string $type) {
            Storage::disk('local')->put('file', $content);

            return app(TextExtraction::class)->of(Storage::disk('local')->path('file'), $type);
        };

        $this->assertSame('One Two & three', $extract('<html><head><style>p {}</style></head><body><p>One</p><p>Two &amp; <b>thr</b>ee</p><script>x()</script></body></html>', 'text/html'));
        $this->assertSame('One Two', $extract('<?xml version="1.0"?><!DOCTYPE a [<!ENTITY x SYSTEM "file:///etc/passwd">]><article><p>One</p><p>Two&x;</p></article>', 'application/xml'));
        $this->assertSame('Příliš žluťoučký', $extract("Příliš \n žluťoučký", 'text/plain'));
        $this->assertSame('caf'."\u{e9}".' au lait', $extract("caf\xE9 au lait", 'text/plain'));
        $this->assertSame('', $extract('%PDF', 'application/pdf'));

        config(['pkp.search.extractors' => ['application/pdf' => ['pdftotext', '%s', '-']]]);
        Process::fake(['*' => Process::result('From the PDF')]);
        $this->assertSame('From the PDF', $extract('%PDF', 'application/pdf'));
        Process::assertRan(fn ($process) => $process->command === ['pdftotext', Storage::disk('local')->path('file'), '-']);
        Process::fake(['*' => Process::result(exitCode: 1)]);
        $this->assertSame('', $extract('%PDF', 'application/pdf'));
        $this->assertLessThanOrEqual(TextExtraction::MAX_BYTES, strlen($extract(str_repeat('žluťoučký ', 100_000), 'text/plain')));
    }

    public function test_a_long_article_can_be_indexed(): void
    {
        $article = $this->publish('Long');
        $this->addGalley($article, 'text/plain', implode(' ', array_map(fn (int $number) => "word$number", range(1, 80_000))));

        UpdateSearchIndex::dispatchSync($article->submission_id);

        $this->assertDatabaseCount('submissions_fulltext', 1);
    }

    public function test_what_people_type_is_written_for_mysql(): void
    {
        $this->assertSame('+turtles +wild', BooleanQuery::from('turtles in the wild'));
        $this->assertSame('+"in the wild" -fish +COVID', BooleanQuery::from('"in the wild" -fish COVID-19'));
        $this->assertSame('+sea +level -tide', BooleanQuery::from('sea-level -tide'));
        $this->assertSame('', BooleanQuery::from('-fish +*()~@<>'));
        $this->assertSame('', BooleanQuery::from('in the'));
    }

    /** @return list<int> */
    private function find(string $query): array
    {
        return array_column($this->getJson("$this->url?$query")->assertOk()->json('data'), 'submissionId');
    }

    /** @param array<string, mixed> $values */
    private function publish(string $title, array $values = [], ?Journal $journal = null): Publication
    {
        $journal ??= $this->journal;
        $article = Submission::factory()->for($journal)->create()->currentPublication;
        $article->update([
            'title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => '2025-01-01',
            'section_id' => Section::factory()->for($journal)->create()->id, ...$values,
        ]);

        return $article;
    }

    private function addGalley(Publication $article, string $type, string $text): void
    {
        Storage::disk('local')->put("galley-$article->id", $text);
        $file = SubmissionFile::factory()->for($article->submission)->inStage(FileStage::Galley)
            ->create(['file_id' => StoredFile::factory()->create(['path' => "galley-$article->id", 'mimetype' => $type])->id]);
        Galley::factory()->for($article)->create(['submission_file_id' => $file->id, 'locale' => 'en']);
    }
}

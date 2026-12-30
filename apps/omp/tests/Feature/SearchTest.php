<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Testing\FillsSearchIndex;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** How readers find books. What a search can ask for is tested in OJS. */
final class SearchTest extends TestCase
{
    use FillsSearchIndex;
    use ShelvesBooks;

    public function test_books_are_found_by_their_texts(): void
    {
        Storage::fake('local');
        $book = $this->putOnline('Peat and its uses', '2026-05-01');
        $this->putOnline('Ferns', '2026-05-02');
        $this->writeBy($book);
        $file = SubmissionFile::factory()->for($book->submission)->create(['file_stage' => FileStage::Galley, 'name' => ['en' => 'text.html']]);
        $file->file->update(['mimetype' => 'text/html']);
        Storage::disk('local')->put($file->file->path, '<p>Sphagnum everywhere</p>');
        $format = PublicationFormat::create(['publication_id' => $book->id, 'name' => ['en' => 'HTML'], 'is_available' => true, 'is_approved' => true, 'seq' => 1]);
        $file->forceFill(['assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id])->save();
        Chapter::create(['publication_id' => $book->id, 'title' => ['en' => 'Liverworts'], 'seq' => 1]);
        $this->fillSearchIndex();

        foreach (['query=peat', 'query=vexley', 'query=sphagnum', 'query=liverworts'] as $question) {
            $this->guest()->getJson("/api/v2/presses/moss/search?$question")->assertOk()
                ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.submissionId', $book->submission_id)->assertJsonPath('data.0.authors', ['Ambrose Vexley']);
            $this->guest()->get("/moss/en/search?$question")->assertOk()->assertSee('Peat and its uses')->assertDontSee('Ferns');
        }

        $this->guest()->getJson('/api/v2/search?query=peat')->assertOk()->assertJsonPath('data.0.press.path', 'moss');
        $this->guest()->get('/index/search?query=peat')->assertOk()->assertSee('Peat and its uses');
        $this->guest()->get('/moss/en/search?query=nothing')->assertOk()->assertSee(__('catalog.noTitlesSearch', ['searchQuery' => 'nothing']));
    }

    public function test_the_index_is_rebuilt(): void
    {
        $book = $this->putOnline('Peat', '2026-05-01');
        $this->assertDatabaseEmpty('submissions_fulltext');

        $this->artisan('omp:search:rebuild', ['context' => 'moss'])->assertSuccessful();
        $this->assertDatabaseHas('submissions_fulltext', ['submission_id' => $book->submission_id, 'title' => 'Peat']);
        $this->artisan('omp:search:rebuild', ['context' => 'heath'])->assertFailed();
    }

    public function test_only_the_form_until_somebody_searches_and_a_link_in_the_header(): void
    {
        $this->putOnline('Peat', '2026-05-01');

        $this->guest()->get('/moss/en/search')->assertOk()->assertSee('name="query"', false)->assertDontSee('Peat')->assertDontSee('noindex');
        $this->guest()->get('/moss/en/about')->assertOk()->assertSee('href="http://localhost/moss/en/search"', false);
        // An earlier address
        $this->get('/moss/en/catalog/results?query=peat')->assertRedirect('/moss/en/search?query=peat');
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $count = fn (string $address) => count($this->queriesOf(fn () => $this->guest()->get($address)->assertOk()));
        $addresses = ['/moss/en/search', '/api/v2/search'];
        $this->writeBy($this->putOnline('Peat', '2026-05-01'));
        array_map($count, $addresses);
        $one = array_map($count, $addresses);
        $this->writeBy($this->putOnline('Ferns', '2026-05-02'));
        $this->writeBy($this->putOnline('Bogs', '2026-05-03'));

        $this->assertSame($one, array_map($count, $addresses));
    }

    private function putOnline(string $title, string $date): Publication
    {
        return $this->book($title, $date)->currentPublication;
    }

    private function writeBy(Publication $book): void
    {
        Contributor::factory()->for($book)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley'], 'include_in_browse' => true]);
    }
}

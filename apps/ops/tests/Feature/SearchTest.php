<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Testing\FillsSearchIndex;
use Pkp\Galleys\Galley;
use Tests\TestCase;

/** How readers find preprints. What a search can ask for is tested in OJS. */
final class SearchTest extends TestCase
{
    use FillsSearchIndex;

    public function test_preprints_are_found_by_their_texts(): void
    {
        Storage::fake('local');
        $preprint = $this->putOnline('Peat and its uses', '2026-05-01');
        $this->putOnline('Ferns', '2026-05-02');
        $this->writeBy($preprint);
        Storage::disk('local')->put($this->withFile($preprint)->file->path, '<p>Sphagnum everywhere</p>');
        $this->fillSearchIndex();

        foreach (['query=peat', 'query=vexley', 'query=sphagnum'] as $question) {
            $this->guest()->getJson("/api/v2/servers/moss/search?$question")->assertOk()
                ->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.submissionId', $preprint->submission_id)->assertJsonPath('data.0.authors', ['Ambrose Vexley']);
            $this->guest()->get("/moss/en/search?$question")->assertOk()->assertSee('Peat and its uses')->assertDontSee('Ferns');
        }

        $this->guest()->getJson('/api/v2/search?query=peat')->assertOk()->assertJsonPath('data.0.server.path', 'moss');
        $this->guest()->get('/index/search?query=peat')->assertOk()->assertSee('Peat and its uses');
        $this->guest()->get('/moss/en/search?query=nothing')->assertOk()->assertSee(__('search.noResults'));
    }

    public function test_the_index_is_rebuilt(): void
    {
        $preprint = $this->putOnline('Peat', '2026-05-01');
        $this->assertDatabaseEmpty('submissions_fulltext');

        $this->artisan('ops:search:rebuild', ['context' => 'moss'])->assertSuccessful();
        $this->assertDatabaseHas('submissions_fulltext', ['submission_id' => $preprint->submission_id, 'title' => 'Peat']);
        $this->artisan('ops:search:rebuild', ['context' => 'heath'])->assertFailed();
    }

    public function test_everything_until_somebody_searches_and_a_link_in_the_header(): void
    {
        $this->putOnline('Peat', '2026-05-01');
        $this->putOnline('Ferns', '2026-05-02');

        $this->guest()->get('/moss/en/search')->assertOk()->assertSeeInOrder(['Ferns', 'Peat'])->assertDontSee('noindex');
        $this->guest()->get('/moss/en/about')->assertOk()->assertSee('href="http://localhost/moss/en/search"', false);
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $count = fn (string $address) => count($this->queriesOf(fn () => $this->guest()->get($address)->assertOk()));
        $addresses = ['/moss/en/search', '/api/v2/search'];
        $add = function (string $title) {
            $preprint = $this->putOnline($title, '2026-05-01');
            $this->writeBy($preprint);
            $this->withFile($preprint);
        };
        $add('Peat');
        array_map($count, $addresses);
        $one = array_map($count, $addresses);
        $add('Ferns');
        $add('Bogs');

        $this->assertSame($one, array_map($count, $addresses));
    }

    private function putOnline(string $title, string $date): Publication
    {
        $preprint = Submission::factory()->create(['context_id' => $this->server->id])->currentPublication;
        $preprint->update(['title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => $date, 'section_id' => $this->server->sections()->firstOrFail()->id]);

        return $preprint;
    }

    private function withFile(Publication $preprint): SubmissionFile
    {
        $file = SubmissionFile::factory()->for($preprint->submission)->create(['file_stage' => FileStage::Galley, 'name' => ['en' => 'text.html']]);
        $file->file->update(['mimetype' => 'text/html']);
        Galley::create(['publication_id' => $preprint->id, 'label' => 'HTML', 'locale' => 'en', 'is_approved' => true, 'seq' => 1, 'submission_file_id' => $file->id]);

        return $file;
    }

    private function writeBy(Publication $preprint): void
    {
        Contributor::factory()->for($preprint)->create(['given_name' => ['en' => 'Ambrose'], 'family_name' => ['en' => 'Vexley'], 'include_in_browse' => true]);
    }
}

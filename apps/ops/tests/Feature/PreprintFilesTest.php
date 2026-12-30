<?php

namespace Tests\Feature;

use App\Enums\UsageType;
use App\Events\ContentViewed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Galleys\Galley;
use Tests\PostsPreprints;
use Tests\TestCase;

/** Full texts of preprints: which address gives what, and to whom. */
final class PreprintFilesTest extends TestCase
{
    use PostsPreprints;

    private Publication $preprint;

    private string $address;

    protected function setUp(): void
    {
        parent::setUp();
        Event::fake([ContentViewed::class]);
        $this->preprint = $this->preprint('Moss', '2026-02-01')->currentPublication;
        $this->address = "/moss/preprint/view/{$this->preprint->submission_id}";
        $this->guest();
    }

    public function test_a_pdf_opens_in_the_page_and_counts_when_it_is_sent(): void
    {
        $galley = $this->galley($this->preprint, 'moss.pdf', 'application/pdf', '%PDF-content');
        $file = "http://localhost/moss/en/preprint/download/{$this->preprint->submission_id}/$galley->id";

        $this->get("$this->address/$galley->id")->assertOk()->assertSee('viewer.html?file='.urlencode("$file?inline=1"), false)->assertSee('Return to Preprint Details');
        Event::assertNotDispatched(ContentViewed::class);

        $this->get($file)->assertOk()->assertDownload('moss.pdf');
        $this->get("$file?inline=1")->assertOk()->assertHeader('Content-Disposition', 'inline; filename=moss.pdf');
        $this->get("$file/$galley->submission_file_id")->assertOk()->assertDownload('moss.pdf');
        $this->get("$file/$galley->submission_file_id/any-name.pdf")->assertOk();
        Event::assertDispatched(fn (ContentViewed $view) => $view->type === UsageType::Galley && $view->galley->is($galley));
        Event::assertDispatched(ContentViewed::class, 4);

        $this->get("$this->address/$galley->id/$galley->submission_file_id")->assertMovedPermanently()->assertRedirect("$file/$galley->submission_file_id");
    }

    public function test_what_no_viewer_shows_is_saved_or_is_elsewhere(): void
    {
        $data = $this->galley($this->preprint, 'data.csv', 'text/csv', 'a,b');
        $pdf = $this->galley($this->preprint, 'moss.pdf', 'application/pdf', '%PDF');
        $remote = $this->preprint->galleys()->create(['label' => 'PDF', 'locale' => 'en', 'seq' => 3, 'remote_url' => 'https://example.org/moss.pdf']);
        app(PluginManager::class)->settings('pdf-viewer', $this->server)->setEnabled(false);

        foreach ([$data, $pdf] as $galley) {
            $this->get("$this->address/$galley->id")->assertRedirect("/moss/preprint/download/{$this->preprint->submission_id}/$galley->id");
        }
        foreach (['view', 'download'] as $page) {
            $this->get("/moss/preprint/$page/{$this->preprint->submission_id}/$remote->id")->assertRedirect('https://example.org/moss.pdf');
        }
    }

    public function test_an_html_text_shows_with_its_files_in_a_sandbox(): void
    {
        $galley = $this->galley($this->preprint, 'text.html', 'text/html', '<html><head></head><body><img src="figure.png"> <a href="ops://preprint/12">{$serverTitle}</a></body></html>');
        $picture = $this->file($this->preprint, 'figure.png', 'image/png', 'PNG', $galley->submissionFile);
        $other = $this->file($this->preprint, 'notes.txt', 'text/plain', 'for moderators');
        $file = "http://localhost/moss/en/preprint/download/{$this->preprint->submission_id}/$galley->id";

        $this->get("$this->address/$galley->id")->assertOk()->assertSee("src=\"$file?inline=1\"", false);
        $text = $this->get("$file?inline=1")->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertSee("$file/$picture->submission_file_id", false)->assertSee('href="http://localhost/moss/en/preprint/view/12">Moss Preprints<', false)->assertSee('<style>', false);
        $this->assertStringContainsString('sandbox', $text->headers->get('Content-Security-Policy'));
        Event::assertDispatched(ContentViewed::class, 1);

        $this->get("$file/$picture->submission_file_id")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get("$file/$other->submission_file_id")->assertNotFound();
        // The text itself saves, so that it never runs as a page of the server.
        $this->get($file)->assertOk()->assertDownload('text.html');
        Event::assertDispatched(ContentViewed::class, 2);

        Storage::disk('local')->delete($galley->submissionFile->file->path);
        $this->get("$file?inline=1")->assertNotFound();
    }

    public function test_before_it_is_posted_its_people_see_it_with_its_pictures(): void
    {
        $this->preprint->update(['status' => PublicationStatus::Queued]);
        $galley = $this->galley($this->preprint, 'text.html', 'text/html', '<img src="figure.png">');
        $picture = $this->file($this->preprint, 'figure.png', 'image/png', 'PNG', $galley->submissionFile);
        $file = "http://localhost/moss/en/preprint/download/{$this->preprint->submission_id}/$galley->id";

        foreach (["$this->address/$galley->id", $file, "$file/$picture->submission_file_id"] as $address) {
            $this->get($address)->assertNotFound();
        }

        $text = $this->as($this->manager)->get("$file?inline=1")->assertOk()->getContent();
        $this->assertSame(1, preg_match('~src="([^"]+)"~', $text, $found));
        // The sandbox does not send who is signed in.
        $address = html_entity_decode($found[1]);
        $this->guest()->get($address)->assertOk();
        $this->get("$address-")->assertNotFound();
    }

    public function test_an_older_version_says_so_and_a_preview_does_not(): void
    {
        $galley = $this->galley($this->preprint, 'moss.pdf', 'application/pdf', '%PDF', ['url_path' => 'full']);
        $new = Publication::factory()->create(['submission_id' => $this->preprint->submission_id, 'status' => PublicationStatus::Published, 'date_published' => '2026-03-01', 'version_major' => 2]);
        $draft = Publication::factory()->create(['submission_id' => $this->preprint->submission_id, 'status' => PublicationStatus::Queued, 'version_major' => 3]);
        $later = $this->galley($draft, 'moss.pdf', 'application/pdf', '%PDF');
        $this->preprint->submission->update(['current_publication_id' => $new->id]);
        $old = "$this->address/version/{$this->preprint->id}";

        // Search engines are led to the current one.
        $this->get($old)->assertOk()->assertSee('outdated')
            ->assertSee("<link rel=\"canonical\" href=\"http://localhost/moss/en/preprint/view/{$this->preprint->submission_id}\">", false);
        $this->get("$old/full")->assertOk()->assertSee('outdated')->assertSee("/version/{$this->preprint->id}/full?inline=1", false);
        // The link that somebody made while it was the current one
        $this->get("$this->address/full")->assertRedirect($this->address);
        $this->get("$this->address/$galley->id")->assertRedirect($this->address);
        $this->get("$this->address/other")->assertNotFound();

        $this->get("$this->address/version/$draft->id/$later->id")->assertNotFound();
        $this->as($this->manager)->get("$this->address/version/$draft->id/$later->id")->assertOk()->assertDontSee('outdated');
    }

    /** In version 3 the rest of the address got lost, and the id of a galley with a path led nowhere. */
    public function test_a_preprint_and_its_galleys_have_one_address(): void
    {
        $galley = $this->galley($this->preprint, 'moss.pdf', 'application/pdf', '%PDF', ['url_path' => 'full']);
        $this->preprint->update(['url_path' => 'on-moss']);

        $this->get($this->address)->assertRedirect('/moss/preprint/view/on-moss');
        $this->get("$this->address/$galley->id?x=1")->assertRedirect('/moss/preprint/view/on-moss/full?x=1');
        $this->get("/moss/preprint/view/on-moss/version/{$this->preprint->id}/$galley->id")->assertRedirect("$this->address/version/{$this->preprint->id}/full");
        $this->get('/moss/preprint/view/on-moss/full')->assertOk();
    }

    public function test_the_page_has_data_sets_apart_from_the_preprint(): void
    {
        $genres = $this->server->genres()->get();
        $text = $this->galley($this->preprint, 'moss.pdf', 'application/pdf', '%PDF', file: ['genre_id' => $genres->firstWhere(fn ($genre) => ! $genre->supplementary && ! $genre->dependent)->genre_id]);
        $data = $this->galley($this->preprint, 'data.csv', 'text/csv', 'a,b', file: ['genre_id' => $genres->firstWhere(fn ($genre) => $genre->supplementary && ! $genre->dependent)->genre_id]);

        $this->get($this->address)->assertOk()
            ->assertViewHas('galleys', fn ($galleys) => $galleys->pluck('galley_id')->values()->all() === [$text->id])
            ->assertViewHas('supplementaryGalleys', fn ($galleys) => $galleys->pluck('galley_id')->values()->all() === [$data->id]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $file
     */
    private function galley(Publication $preprint, string $name, string $type, string $content, array $attributes = [], array $file = []): Galley
    {
        $file = $this->file($preprint, $name, $type, $content, attributes: ['file_stage' => FileStage::Galley, ...$file]);

        return $preprint->galleys()->create(['label' => 'Text', 'locale' => 'en', 'seq' => $preprint->galleys()->count(), 'submission_file_id' => $file->submission_file_id, ...$attributes])->fresh('submissionFile');
    }

    /** @param array<string, mixed> $attributes */
    private function file(Publication $preprint, string $name, string $type, string $content, ?SubmissionFile $for = null, array $attributes = []): SubmissionFile
    {
        Storage::disk('local')->put($path = "contexts/{$this->server->id}/$name", $content);

        return SubmissionFile::factory()->inStage(FileStage::Dependent)->create([
            'submission_id' => $preprint->submission_id, 'file_id' => StoredFile::factory()->create(['path' => $path, 'mimetype' => $type])->file_id,
            'name' => ['en' => $name], 'assoc_type' => $for?->getMorphClass(), 'assoc_id' => $for?->submission_file_id, ...$attributes,
        ]);
    }
}

<?php

namespace Tests\Feature\Site;

use App\Enums\IssueAccess;
use App\Events\ContentViewed;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StoredFile;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Galleys\Galley;

final class ArticleGalleyTest extends PageTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Event::fake([ContentViewed::class]);
    }

    public function test_a_pdf_opens_in_the_page_and_counts_once_when_it_is_sent(): void
    {
        $article = $this->article(['title' => ['en' => 'On Quarks']]);
        $galley = $this->galley($article, 'quarks.pdf', 'application/pdf', '%PDF-content');
        $id = $article->submission_id;

        $this->visit("/physics/article/view/$id/$galley->id")->assertOk()
            ->assertSee('viewer.html?file='.urlencode("http://localhost/physics/en/article/download/$id/$galley->id?inline=1"), false)
            ->assertSee("href=\"http://localhost/physics/en/article/view/$id\"", false)
            ->assertSee('noindex');
        $this->get('/build/plugins/pdf-viewer/pdfjs-6.4.299/web/viewer.html')->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8');
        Event::assertNotDispatched(ContentViewed::class);

        $url = "/physics/article/download/$id/$galley->id";
        $this->visit($url)->assertOk()->assertDownload('quarks.pdf');
        $this->visit("$url?inline=1")->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertHeader('Content-Disposition', 'inline; filename=quarks.pdf');
        Event::assertDispatched(ContentViewed::class, 2);

        $this->withHeader('Range', 'bytes=5-8')->visit("$url?inline=1")->assertStatus(206)->assertHeader('Content-Range', 'bytes 5-8/12');
        Event::assertDispatched(ContentViewed::class, 2);
    }

    public function test_what_no_viewer_shows_is_saved_or_is_elsewhere(): void
    {
        $article = $this->article();
        $id = $article->submission_id;
        $data = $this->galley($article, 'data.csv', 'text/csv', 'a,b');
        $remote = Galley::factory()->for($article)->remote()->create();
        $pdf = $this->galley($article, 'a.pdf', 'application/pdf', '%PDF');
        app(PluginManager::class)->settings('pdf-viewer', $this->journal)->setEnabled(false);

        foreach ([$data, $pdf] as $galley) {
            $this->visit("/physics/article/view/$id/$galley->id")->assertRedirect("http://localhost/physics/en/article/download/$id/$galley->id");
        }
        foreach (['view', 'download'] as $page) {
            $this->visit("/physics/article/$page/$id/$remote->id")->assertRedirect('https://example.org/article.pdf');
        }
        // A link can have the file that was there before.
        $pdf->update(['remote_url' => 'https://example.org/moved.pdf']);
        $this->visit("/physics/article/download/$id/$pdf->id")->assertRedirect('https://example.org/moved.pdf');
        $this->visit("/physics/article/view/$id")->assertOk()->assertDontSee('citation_pdf_url');
        $this->visit("/physics/article/view/$id/999")->assertNotFound();
        $this->visit("/physics/article/download/$id/99999999999999999999")->assertNotFound();
    }

    public function test_an_html_text_shows_with_its_files_in_a_sandbox(): void
    {
        $article = $this->article();
        $id = $article->submission_id;
        $galley = $this->galley($article, 'text.html', 'text/html', '<html><head><link rel="stylesheet" href="look.css"></head><body><img src="figure.png"><script src="move.js"></script></body></html>');
        $style = $this->file($article, $galley->submissionFile, 'look.css', 'text/plain', 'body { color: red }');
        $picture = $this->file($article, $galley->submissionFile, 'figure.png', 'image/png', 'PNG');
        $other = $this->file($article, null, 'reviewers.txt', 'text/plain', 'names');
        $url = "http://localhost/physics/en/article/download/$id/$galley->id";

        $this->visit("/physics/article/view/$id/$galley->id")->assertOk()->assertSee("src=\"$url?inline=1\"", false);
        $text = $this->visit("$url?inline=1")->assertOk()->assertHeader('Content-Type', 'text/html; charset=utf-8')
            ->assertSee("$url/$style->submission_file_id", false)->assertSee("$url/$picture->submission_file_id", false);
        $this->assertStringContainsString('sandbox', $text->headers->get('Content-Security-Policy'));
        $this->assertStringNotContainsString('allow-same-origin', $text->headers->get('Content-Security-Policy'));

        $this->visit("$url/$style->submission_file_id")->assertOk()->assertHeader('Content-Type', 'text/css; charset=utf-8');
        $this->visit("$url/$picture->submission_file_id")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->visit("$url/$other->submission_file_id")->assertNotFound();
        // The text itself saves, so that it never runs as a page of the journal.
        $this->visit($url)->assertOk()->assertDownload('text.html');
        Event::assertDispatched(ContentViewed::class, 2);
    }

    public function test_the_files_of_a_text_that_is_not_free_have_a_key(): void
    {
        $issue = $this->issue(['access_status' => IssueAccess::Subscription]);
        $this->journal->update(['publishing_mode' => PublishingMode::Subscription]);
        $article = $this->article(['issue_id' => $issue->id]);
        $galley = $this->galley($article, 'text.html', 'text/html', '<img src="figure.png">');
        $picture = $this->file($article, $galley->submissionFile, 'figure.png', 'image/png', 'PNG');
        $url = "http://localhost/physics/en/article/download/$article->submission_id/$galley->id";

        $this->visit("$url?inline=1")->assertForbidden();
        $this->visit("$url/$picture->submission_file_id")->assertForbidden();

        $text = $this->visit("$url?inline=1", $this->userWithRole(Role::Manager, $this->journal))->assertOk()->getContent();
        $this->assertSame(1, preg_match('~src="([^"]+)"~', $text, $found));
        // The sandbox does not send who is signed in.
        $address = html_entity_decode($found[1]);
        $this->visit($address)->assertOk();
        $this->visit(str_replace("/$picture->submission_file_id?", '/999?', $address))->assertNotFound();
        $this->visit("$address-")->assertForbidden();
    }

    /** @param array<string, mixed> $closed */
    #[DataProvider('closedJournals')]
    public function test_the_files_of_a_text_have_a_key_when_the_journal_is_not_for_everybody(array $closed): void
    {
        $article = $this->article();
        $galley = $this->galley($article, 'text.html', 'text/html', '<img src="figure.png">');
        $picture = $this->file($article, $galley->submissionFile, 'figure.png', 'image/png', 'PNG');
        $url = "http://localhost/physics/en/article/download/$article->submission_id/$galley->id";
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $this->visit("$url?inline=1")->assertOk()->assertSee("src=\"$url/$picture->submission_file_id\"", false);

        $this->journal->update($closed);
        $this->assertNotSame(200, $this->visit("$url/$picture->submission_file_id")->status());
        $this->assertSame(1, preg_match('~src="([^"]+)"~', $this->visit("$url?inline=1", $manager)->assertOk()->getContent(), $found));

        $address = html_entity_decode($found[1]);
        $this->visit($address)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertNotSame(200, $this->visit("$address-")->status());
        // It opens this file, not the text.
        $this->assertNotSame(200, $this->visit(str_replace("/$picture->submission_file_id?", '?', $address))->status());
    }

    /** @return array<string, array{array<string, mixed>}> */
    public static function closedJournals(): array
    {
        return [
            'readers sign in' => [['restrict_site_access' => true]],
            'not enabled' => [['enabled' => false]],
            'published elsewhere' => [['publishing_mode' => PublishingMode::None]],
        ];
    }

    public function test_files_of_an_unpublished_article_are_not_found(): void
    {
        $article = $this->article(['status' => PublicationStatus::Queued]);
        $galley = $this->galley($article, 'a.pdf', 'application/pdf', '%PDF');

        foreach (['view', 'download'] as $page) {
            $url = "/physics/article/$page/$article->submission_id/$galley->id";
            $this->visit($url)->assertNotFound();
            $this->visit($url, $this->userWithRole(Role::Reader, $this->journal))->assertNotFound();
            $this->visit($url, $this->userWithRole(Role::Manager, $this->journal))->assertOk();
        }
    }

    public function test_who_has_to_pay_is_told_how(): void
    {
        $issue = $this->issue(['access_status' => IssueAccess::Subscription]);
        $article = $this->article(['issue_id' => $issue->id, 'title' => ['en' => 'On <i>Quarks</i>']]);
        $galley = $this->galley($article, 'a.pdf', 'application/pdf', '%PDF');
        $this->journal->update([
            'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true, 'payment_plugin_name' => 'ManualPayment', 'manual_payment_instructions' => 'By bank',
            'currency' => 'EUR', 'purchase_article_fee' => 7.5,
        ]);
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $id = $article->submission_id;

        $this->visit("/physics/article/view/$id")->assertOk();
        foreach (['view', 'download'] as $page) {
            $this->visit("/physics/article/$page/$id/$galley->id", $reader)->assertForbidden()
                ->assertSee('<h1 class="page-title">On <i>Quarks</i></h1>', false)
                ->assertSee(__('plugins.themes.eidos.article.lockedWithPrice'))
                ->assertSee("action=\"http://localhost/physics/en/article/buy/$id\"", false);
        }
        Event::assertNotDispatched(ContentViewed::class, fn (ContentViewed $event) => $event->galley !== null);

        $this->actingAs($reader)->post("/physics/article/buy/$id")->assertRedirect();
        $this->assertTrue(OpenPayment::query()->exists());
    }

    public function test_old_addresses_lead_to_the_file(): void
    {
        $article = $this->article(['url_path' => 'quarks']);
        $id = $article->submission_id;
        $galley = $this->galley($article, 'a.pdf', 'application/pdf', '%PDF');
        $supplement = $this->galley($article, 'data.csv', 'text/csv', 'a,b');
        $supplement->submissionFile->settingRows()->insert(['submission_file_id' => $supplement->submission_file_id, 'locale' => '', 'setting_name' => 'old-supp-id', 'setting_value' => '77']);

        $this->visit("/physics/article/view/$id/$galley->id?x=1")->assertRedirect("http://localhost/physics/en/article/view/quarks/$galley->id?x=1");
        $this->visit("/physics/article/viewFile/$id/$galley->id")->assertStatus(301)->assertRedirect("http://localhost/physics/en/article/download/quarks/$galley->id");
        $this->visit("/physics/article/downloadSuppFile/$id/77")->assertStatus(301)->assertRedirect("http://localhost/physics/en/article/download/quarks/$supplement->id");
        $this->visit("/physics/article/downloadSuppFile/$id/78")->assertNotFound();

        $article->update(['status' => PublicationStatus::Queued]);
        $this->visit("/physics/article/downloadSuppFile/$id/77")->assertNotFound();
    }

    private function galley(Publication $article, string $name, string $type, string $content): Galley
    {
        $file = $this->file($article, null, $name, $type, $content, FileStage::Galley);

        return Galley::factory()->for($article)->create(['label' => 'Text', 'submission_file_id' => $file->submission_file_id])->fresh('submissionFile');
    }

    private function file(Publication $article, ?SubmissionFile $for, string $name, string $type, string $content, FileStage $stage = FileStage::Dependent): SubmissionFile
    {
        Storage::disk('local')->put($path = "journals/1/$name", $content);

        return SubmissionFile::factory()->inStage($stage)->create([
            'submission_id' => $article->submission_id, 'file_id' => StoredFile::factory()->create(['path' => $path, 'mimetype' => $type])->file_id,
            'name' => ['en' => $name], 'assoc_type' => $for?->getMorphClass(), 'assoc_id' => $for?->submission_file_id,
        ]);
    }
}

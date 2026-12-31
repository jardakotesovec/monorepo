<?php

namespace Tests\Feature;

use App\Enums\SalesType;
use App\Files\Terms;
use App\Models\PublicationFormat;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\ManualPayment;
use Tests\TestCase;

/** Files of books that readers have to pay or to sign in for. */
final class SalesTest extends TestCase
{
    private const string PRICE = '25.00';

    private PublicationFormat $format;

    private SubmissionFile $file;

    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();
        $this->press->update(['currency' => 'USD', 'payments_enabled' => true, 'payment_plugin_name' => ManualPayment::NAME, 'manual_payment_instructions' => "IBAN 123\nMoss Bank"]);
        $this->format = $this->addFormat('PDF');
        $this->as($this->manager);
        $this->file = SubmissionFile::findOrFail($this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $this->format->id]));
        Terms::set($this->file, SalesType::DirectSales, self::PRICE);
        $this->publication()->update(['abstract' => ['en' => '<p>Moss is green.</p>']]);
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();
        $this->reader = User::factory()->create()->fresh();
    }

    public function test_a_guest_signs_in_buys_a_file_and_reads_it(): void
    {
        $this->guest()->get($this->book())->assertOk()->assertSee('Purchase PDF (25.00 USD)');
        $this->get($this->page())->assertRedirect('http://localhost/moss/en/login')->assertSessionHas('url.intended', "http://localhost{$this->page()}");

        // The page of the file comes back after signing in, with the offer.
        $this->visit($this->page())->assertForbidden()->assertSee('Purchase PDF (25.00 USD)')->assertSee('Moss.pdf');
        $page = $this->post($this->page())->assertRedirect()->headers->get('Location');
        $payment = OpenPayment::query()->sole();
        $this->assertSame("http://localhost/moss/en/payment/pay/$payment->id", $page);

        // A second click is the same request.
        $this->post($this->page())->assertRedirect($page);
        $this->get($page)->assertOk()->assertSee('On moss (Moss.pdf)')->assertSee(self::PRICE)->assertSee("IBAN 123<br />\nMoss Bank", false);
        $this->followingRedirects()->post("$page/announcement")->assertOk()->assertSee(__('payment.announced'));
        $this->assertStringContainsString('On moss (Moss.pdf)', $this->sentMail('office@example.org')->sole()->getHtmlBody());
        $this->visit($this->page())->assertForbidden();

        // The press has the money.
        $this->as($this->manager)->getJson($this->url('openPayments'))->assertOk()->assertJsonPath('data.0.item.name', 'On moss (Moss.pdf)')->assertJsonPath('data.0.type', 'purchaseFile');
        $this->postJson($this->url("openPayments/$payment->id/confirm"))->assertCreated()->assertJsonPath('data.amount', self::PRICE)->assertJsonPath('data.currency', 'USD');

        $this->visit($page)->assertOk()->assertSee(__('payment.paymentReceived'))->assertSee("http://localhost{$this->page('/en')}");
        $this->visit($this->page())->assertOk()->assertSee('viewer.html?file=', false);
        $this->visit($this->download())->assertOk()->assertDownload('Moss.pdf');
        // What they have needs no price.
        $this->visit($this->book())->assertOk()->assertDontSee('Purchase PDF');
        $this->guest()->get($this->download())->assertRedirect('http://localhost/moss/en/login');
    }

    public function test_who_bought_a_file_reads_it_in_later_versions(): void
    {
        $this->pay();
        $this->as($this->manager);
        $new = Publication::findOrFail($this->postJson($this->toPublication('versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertCreated()->json('data.id'));
        $format = $new->publicationFormats()->sole();
        $file = $format->files()->sole();
        $this->assertSame($this->file->id, $file->source_submission_file_id);
        // Another document, so that only the copy knows where it comes from.
        $file->update(['file_id' => SubmissionFile::factory()->create()->file_id]);
        $this->postJson($this->to("publications/$new->id/publish"))->assertOk();

        $url = "/moss/catalog/view/{$this->submission->id}/$format->id/$file->submission_file_id";
        $this->visit($url)->assertOk();
        $this->visit($this->page('', "version/{$this->format->publication_id}/"))->assertOk();
        $this->visit($url, User::factory()->create()->fresh())->assertForbidden();
    }

    /** Version 3 did not note where a copy comes from. */
    public function test_a_copy_that_version_3_made_is_known_by_its_document(): void
    {
        $this->pay();
        $copy = $this->file->replicate();
        $copy->save();

        $this->visit("/moss/catalog/view/{$this->submission->id}/{$this->format->id}/$copy->submission_file_id")->assertOk();
        // That of another reader does not help.
        CompletedPayment::query()->update(['user_id' => $this->author->id]);
        $this->visit($this->page())->assertForbidden();
    }

    public function test_nothing_leads_around_the_payment(): void
    {
        $addresses = [
            $this->page(), $this->download(), "{$this->download()}?inline=1", "{$this->download()}?inline=1&key=0",
            $this->page('/en'), $this->page('', "version/{$this->format->publication_id}/"), $this->download("version/{$this->format->publication_id}/"),
        ];

        foreach ($addresses as $address) {
            $this->visit($address)->assertForbidden();
            $this->guest()->get($address)->assertRedirect('http://localhost/moss/en/login');
        }

        // Neither do search engines, feeds and harvesters get an address that would not open.
        $this->guest()->get($this->book())->assertOk()->assertDontSee('citation_pdf_url');
        $this->get('/moss/sitemap')->assertOk()->assertDontSee('/catalog/download/');
    }

    public function test_an_html_text_for_sale_keeps_its_pictures(): void
    {
        $this->as($this->manager);
        $text = SubmissionFile::findOrFail($this->addFile('galley', 'Moss.html', ['publicationFormatId' => $this->format->id]));
        $text->file->update(['mimetype' => 'text/html']);
        $picture = $this->addFile('dependent', 'moss.png', ['parentFileId' => $text->id, 'genreId' => $this->press->genres()->where('dependent', true)->firstOrFail()->id]);
        Terms::set($text, SalesType::DirectSales, '9.90');
        $picture = "/moss/catalog/download/{$this->submission->id}/{$this->format->id}/$picture";

        $this->visit($picture)->assertForbidden();
        $this->guest()->get($picture)->assertRedirect();
        $this->pay($text);
        $this->visit($picture)->assertOk();

        // The text runs in a sandbox, where nobody is signed in: the addresses in it have a key.
        Storage::disk('local')->put($text->file->path, '<html><head></head><body><img src="moss.png"></body></html>');
        $html = $this->visit("/moss/catalog/download/{$this->submission->id}/{$this->format->id}/$text->id?inline=1")->assertOk()->getContent();
        $this->assertSame(1, preg_match('/src="([^"]+key=[^"]+)"/', $html, $found));
        $this->guest()->get(html_entity_decode($found[1]))->assertOk();
        $this->get(str_replace('key=', 'key=0', html_entity_decode($found[1])))->assertRedirect();
    }

    public function test_free_files_can_ask_for_an_account(): void
    {
        Terms::set($this->file, SalesType::OpenAccess);
        $this->guest()->get($this->page())->assertOk();
        $this->get($this->book())->assertSee('citation_pdf_url');

        $this->press->update(['restrict_work_access' => true]);
        $this->guest()->get($this->page())->assertRedirect('http://localhost/moss/en/login');
        $this->get($this->book())->assertOk()->assertSee($this->page('/en'))->assertDontSee('citation_pdf_url');
        $this->visit($this->page())->assertOk();
    }

    public function test_nobody_buys_from_a_press_that_takes_no_payments(): void
    {
        $this->pay($other = SubmissionFile::findOrFail($this->as($this->manager)->addFile('galley', 'Fern.pdf', ['publicationFormatId' => $this->format->id])));
        Terms::set($other, SalesType::DirectSales, '9.90');

        foreach (['payments_enabled' => false, 'currency' => null, 'manual_payment_instructions' => ''] as $setting => $value) {
            $before = $this->press->$setting;
            $this->press->update([$setting => $value]);
            $this->guest()->get($this->book())->assertOk()->assertDontSee('/catalog/view/');
            $this->get($this->page())->assertNotFound();
            $this->visit($this->page())->assertNotFound();
            $this->post($this->page())->assertRedirect("http://localhost{$this->page('/en')}");
            // Who bought it before keeps it.
            $this->visit("/moss/catalog/view/{$this->submission->id}/{$this->format->id}/$other->submission_file_id")->assertOk();
            // The interface offers no prices then, and no page of payments if there are none.
            $this->as($this->manager)->getJson($this->url('me'))->assertOk()
                ->assertJsonPath('data.context.features.sales', false)->assertJsonPath('data.context.features.payments', $setting !== 'payments_enabled');
            $this->press->update([$setting => $before]);
        }

        $this->as($this->manager)->getJson($this->url('me'))->assertOk()->assertJsonPath('data.context.features.sales', true);
        $this->visit($this->page())->assertForbidden();
        $this->assertDatabaseEmpty('queued_payments');
    }

    public function test_only_what_is_for_sale_can_be_bought(): void
    {
        $this->guest()->post($this->page())->assertRedirect('http://localhost/moss/en/login');

        $this->format->update(['is_available' => false]);
        $this->visit($this->page())->assertNotFound();
        $this->post($this->page())->assertNotFound();
        $this->format->update(['is_available' => true]);
        Terms::set($this->file, SalesType::OpenAccess);
        $this->visit($this->page())->assertOk();
        $this->post($this->page())->assertRedirect("http://localhost{$this->page('/en')}");
        $this->assertDatabaseEmpty('queued_payments');
    }

    public function test_nobody_pays_for_what_is_not_for_sale_any_more(): void
    {
        $this->visit($this->page())->assertForbidden();
        $page = $this->post($this->page())->headers->get('Location');
        $this->get($page)->assertOk()->assertSee('Moss Bank');

        foreach ([SalesType::OpenAccess, SalesType::NotAvailable, null] as $type) {
            $type === null ? $this->file->delete() : Terms::set($this->file, $type);
            $this->get($page)->assertOk()->assertSee(__('payment.error.expired'))->assertDontSee('Moss Bank')->assertDontSee('()');
            $this->post($page)->assertRedirect($page)->assertSessionHas('error', __('payment.error.expired'));
        }

        // Who had sent the money before can still say so, and the press still knows of it.
        $this->post("$page/announcement")->assertRedirect($page)->assertSessionHas('status');
        $this->as($this->manager)->getJson($this->url('openPayments'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.item.name', '');
    }

    public function test_the_payments_of_others_do_not_exist(): void
    {
        $this->visit($this->page())->assertForbidden();
        $page = $this->post($this->page())->headers->get('Location');
        $payment = OpenPayment::query()->sole();
        Press::factory()->create(['path' => 'fern']);

        $this->visit($page, $this->manager)->assertNotFound()->assertDontSee(self::PRICE);
        $this->post($page)->assertNotFound();
        $this->post("$page/announcement")->assertNotFound();
        $this->visit("/fern/payment/pay/$payment->id")->assertNotFound();
        $this->visit("/moss/payment/plugin/ManualPayment/notify/$payment->id")->assertRedirect($page);

        foreach ([$this->editor, $this->reader] as $user) {
            $this->as($user)->getJson($this->url('payments'))->assertForbidden();
            $this->postJson($this->url("openPayments/$payment->id/confirm"))->assertForbidden();
            $this->deleteJson($this->url("openPayments/$payment->id"))->assertForbidden();
        }
    }

    public function test_managers_see_and_withdraw_payments(): void
    {
        $paid = $this->pay();
        $this->visit($this->page(), $this->person('Ada', 'Buyer', 'reader'))->assertForbidden();
        $this->post($this->page());
        $open = OpenPayment::query()->sole();
        $this->as($this->manager);

        $this->getJson($this->url("payments?search={$this->reader->username}"))->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $paid->id)->assertJsonPath('data.0.user.email', $this->reader->email);
        $this->getJson($this->url('payments?search=nobody'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->url("payments/$paid->id"))->assertOk()->assertJsonPath('data.item.name', 'On moss (Moss.pdf)');
        $this->assertStringContainsString("$paid->id,", $this->get($this->url('payments'), ['Accept' => 'text/csv'])->assertOk()->streamedContent());

        $this->getJson($this->url('openPayments'))->assertOk()->assertJsonPath('data.*.id', [$open->id]);
        $this->deleteJson($this->url("openPayments/$open->id"))->assertNoContent();
        $this->assertDatabaseEmpty('queued_payments');
    }

    private function visit(string $url, ?User $user = null): TestResponse
    {
        $this->flushSession();

        return $this->guest()->actingAs($user ?? $this->reader, 'web')->get($url);
    }

    private function pay(?SubmissionFile $file = null): CompletedPayment
    {
        return CompletedPayment::factory()->create([
            'context_id' => $this->press->id, 'user_id' => $this->reader->id, 'assoc_id' => ($file ?? $this->file)->id, 'amount' => self::PRICE,
        ]);
    }

    private function book(): string
    {
        return "/moss/catalog/book/{$this->submission->id}";
    }

    private function page(string $locale = '', string $version = ''): string
    {
        return "/moss$locale/catalog/view/{$this->submission->id}/$version{$this->format->id}/{$this->file->id}";
    }

    private function download(string $version = ''): string
    {
        return "/moss/catalog/download/{$this->submission->id}/$version{$this->format->id}/{$this->file->id}";
    }
}

<?php

namespace Tests\Feature\Plugins;

use App\Enums\PaymentType;
use App\Enums\SalesType;
use App\Files\Terms;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Tests\TestCase;

/** A file that is paid at PayPal. What can go wrong there is tested with subscriptions of journals. */
final class PaypalTest extends TestCase
{
    /** @var array<string, mixed> what PayPal knows about the order */
    private array $order = [];

    public function test_a_file_is_paid_at_paypal_and_can_be_read(): void
    {
        config(['pkp.sandbox' => false]);
        $this->press->update(['currency' => 'USD', 'payments_enabled' => true, 'payment_plugin_name' => 'PaypalPayment']);
        app(PluginManager::class)->settings('paypal', $this->press)->update(['test_mode' => true, 'client_id' => 'id', 'secret' => 'hush']);
        $this->as($this->manager)->getJson($this->url('settings/payments'))->assertOk()->assertJsonPath('data.paymentMethods.*.name', ['PaypalPayment', 'ManualPayment']);

        $format = $this->addFormat('PDF');
        $file = SubmissionFile::findOrFail($this->addFile('galley', 'Moss.pdf', ['publicationFormatId' => $format->id]));
        Terms::set($file, SalesType::DirectSales, '25.00');
        $this->publication()->update(['abstract' => ['en' => '<p>Moss is green.</p>']]);
        $this->postJson($this->toPublication('publish'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertOk();

        $this->guest()->actingAs(User::factory()->create()->fresh(), 'web');
        $url = "/moss/catalog/view/{$this->submission->id}/$format->id/$file->id";
        $this->get($url)->assertForbidden();
        $page = $this->post($url)->assertRedirect()->headers->get('Location');
        $payment = OpenPayment::query()->sole();

        Http::preventStrayRequests();
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token', 'token_type' => 'Bearer', 'expires_in' => 32400]),
            '*/v2/checkout/orders' => function (Request $request) {
                $this->order = $request['purchase_units'][0];

                return Http::response(['id' => 'ORDER1', 'links' => [['href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER1', 'rel' => 'payer-action', 'method' => 'GET']]]);
            },
            '*/v2/checkout/orders/ORDER1/capture' => fn () => Http::response(['id' => 'ORDER1', 'status' => 'COMPLETED', 'purchase_units' => [
                [...$this->order, 'payments' => ['captures' => [['id' => 'C1', 'status' => 'COMPLETED']]]],
            ]], 201),
            '*/v2/checkout/orders/ORDER1' => fn () => Http::response(['id' => 'ORDER1', 'status' => 'APPROVED', 'purchase_units' => [$this->order]]),
        ]);
        $this->get($page)->assertOk()->assertSee(__('payment.payNow'));
        $this->post($page)->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER1');
        $this->get("/moss/payment/paypal/$payment->id?token=ORDER1")->assertRedirect($page);

        $paid = CompletedPayment::query()->sole();
        $this->assertSame([PaymentType::PurchaseFile, $file->id, '25.00', 'PaypalPayment'], [$paid->payment_type, $paid->assoc_id, $paid->amount, $paid->payment_method_plugin_name]);
        $this->get($url)->assertOk();
    }
}

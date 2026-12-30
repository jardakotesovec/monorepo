<?php

namespace Tests\Feature\Plugins;

use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Sleep;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Payments\PaymentAnnounced;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\Price;
use Pkp\Core\Plugins\PluginManager;
use Tests\Feature\Site\PageTestCase;

/** With answers as PayPal documents them. Nothing leaves the test. */
final class PaypalTest extends PageTestCase
{
    private User $reader;

    private Subscription $subscription;

    /** @var array<string, mixed> what PayPal knows about the order */
    private array $order = [];

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        config(['pkp.sandbox' => false]);
        $this->journal->update([
            'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true, 'payment_plugin_name' => 'PaypalPayment',
            'contact_email' => 'contact@example.org',
        ]);
        app(PluginManager::class)->settings('paypal', $this->journal)->update(['test_mode' => true, 'client_id' => 'id', 'secret' => 'hush']);
        $this->reader = $this->userWithRole(Role::Reader, $this->journal);
        $this->subscription = Subscription::factory()->for($this->journal)->create(['user_id' => $this->reader->id, 'status' => SubscriptionStatus::AwaitingOnlinePayment]);
    }

    public function test_a_subscription_is_paid_at_paypal(): void
    {
        $this->answer();
        $payment = $this->request();
        $page = "http://localhost/physics/en/payment/pay/$payment->id";

        $this->visit("/physics/payment/pay/$payment->id", $this->reader)->assertOk()->assertSee('PayPal')->assertSee(__('payment.payNow'));
        Http::assertNothingSent();

        $this->post("/physics/payment/pay/$payment->id")->assertRedirect('https://www.sandbox.paypal.com/checkoutnow?token=ORDER1');
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api-m.sandbox.paypal.com/v1/oauth2/token'
            && $request->hasHeader('Authorization', 'Basic '.base64_encode('id:hush')));
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api-m.sandbox.paypal.com/v2/checkout/orders'
            && $request['purchase_units'][0]['amount'] === ['currency_code' => 'EUR', 'value' => '50.00']
            && $request['payment_source']['paypal']['experience_context']['return_url'] === "http://localhost/physics/en/payment/paypal/$payment->id"
            && $request['payment_source']['paypal']['experience_context']['cancel_url'] === $page);

        $this->get("/physics/payment/paypal/$payment->id?token=ORDER1&PayerID=X")->assertRedirect($page);
        $this->assertSame(['PaypalPayment', '50.00'], [CompletedPayment::sole()->payment_method_plugin_name, CompletedPayment::sole()->amount]);
        $this->assertSame(SubscriptionStatus::Active, $this->subscription->refresh()->status);
        $end = $this->subscription->date_end;

        $this->get("/physics/payment/paypal/$payment->id?token=ORDER1&PayerID=X")->assertRedirect($page);
        $this->assertDatabaseCount('completed_payments', 1);
        $this->assertEquals($end, $this->subscription->refresh()->date_end);
        $this->visit("/physics/payment/pay/$payment->id", $this->reader)->assertOk()->assertSee(__('payment.paymentReceived'));
    }

    public function test_an_order_for_something_else_pays_nothing(): void
    {
        $this->answer();
        $payment = $this->request();
        $this->actingAs($this->reader)->post("/physics/payment/pay/$payment->id")->assertRedirect();
        $good = $this->order;

        foreach ([
            ['custom_id' => "$payment->id-0"],
            ['custom_id' => null],
            ['amount' => ['currency_code' => 'EUR', 'value' => '1.00']],
            ['amount' => ['currency_code' => 'HUF', 'value' => '50.00']],
        ] as $change) {
            $this->order = $good;
            $this->order['purchase_units'][0] = [...$good['purchase_units'][0], ...$change];
            $this->get("/physics/payment/paypal/$payment->id?token=ORDER1")->assertRedirect()->assertSessionHas('error');
        }

        // Paid once already, for another payment.
        $this->order = $good;
        $other = $this->request(60);
        $this->get("/physics/payment/paypal/$other->id?token=ORDER1")->assertRedirect()->assertSessionHas('error');

        Http::assertNotSent(fn (Request $request) => str_ends_with($request->url(), '/capture'));
        $this->assertDatabaseEmpty('completed_payments');
    }

    public function test_money_that_paypal_holds_back_waits_for_the_journal(): void
    {
        $this->answer(capture: 'PENDING');
        $payment = $this->request();
        $this->actingAs($this->reader)->post("/physics/payment/pay/$payment->id");
        $this->get("/physics/payment/paypal/$payment->id?token=ORDER1")->assertRedirect();
        $this->get("/physics/payment/paypal/$payment->id?token=ORDER1")->assertRedirect();

        $this->assertDatabaseEmpty('completed_payments');
        Mail::assertQueued(PaymentAnnounced::class, 1);
        $this->visit("/physics/payment/pay/$payment->id", $this->reader)->assertOk()->assertDontSee(__('payment.payNow'));
    }

    public function test_paypal_fails(): void
    {
        $payment = $this->request();
        $answer = fn () => Http::response();
        Http::fake(function () use (&$answer) {
            return $answer();
        });

        foreach ([fn () => throw new ConnectionException('down'), fn () => Http::response(['name' => 'INVALID'], 422), fn () => Http::response(['links' => []])] as $answer) {
            $this->actingAs($this->reader)->post("/physics/payment/pay/$payment->id")
                ->assertRedirect("http://localhost/physics/en/payment/pay/$payment->id")->assertSessionHas('error', __('payment.error.provider'));
        }
    }

    public function test_a_second_order_for_the_same_payment_takes_no_money(): void
    {
        $this->answer(capture: 'PENDING');
        $payment = $this->request();
        $url = "/physics/payment/paypal/$payment->id?token=ORDER1";
        $this->actingAs($this->reader)->post("/physics/payment/pay/$payment->id");
        $captured = fn () => Http::recorded(fn (Request $request) => str_ends_with($request->url(), '/capture'))->count();

        // The other one is being captured at the moment, and then has paid it.
        Sleep::fake();
        Sleep::whenFakingSleep(fn () => $this->travel(31)->seconds());
        $lock = Cache::lock("paypal-payment:$payment->id", 120);
        $lock->get();
        $this->get($url)->assertRedirect()->assertSessionHas('error', __('plugins.paymethod.paypal.unsure'));
        $this->assertSame(0, $captured());
        $lock->release();

        // PayPal holds the money of the other one back.
        $payment->update(['date_announced' => now()]);
        $this->get($url)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(0, $captured());
        $this->assertDatabaseEmpty('completed_payments');
    }

    public function test_a_payment_that_is_declined(): void
    {
        $this->answer(capture: 'DECLINED');
        $payment = $this->request();
        $this->actingAs($this->reader)->post("/physics/payment/pay/$payment->id");

        $this->get("/physics/payment/paypal/$payment->id?token=ORDER1")->assertRedirect()->assertSessionHas('error');
        $this->assertDatabaseEmpty('completed_payments');
        $this->visit("/physics/payment/pay/$payment->id", $this->reader)->assertOk()->assertSee(__('payment.payNow'));
    }

    public function test_others_and_nonsense_capture_nothing(): void
    {
        $payment = $this->request();
        $url = "/physics/payment/paypal/$payment->id";

        $this->visit("$url?token=ORDER1")->assertRedirect('http://localhost/physics/en/login');
        $this->visit("$url?token=ORDER1", User::factory()->create())->assertRedirect("http://localhost/physics/en/payment/pay/$payment->id");
        $this->visit($url, $this->reader)->assertRedirect();
        $this->visit("$url?token[]=x", $this->reader)->assertRedirect();
        Http::assertNothingSent();
    }

    public function test_a_site_for_trying_things_out_sends_nothing(): void
    {
        config(['pkp.sandbox' => true]);
        $payment = $this->request();

        $this->actingAs($this->reader)->post("/physics/payment/pay/$payment->id")->assertRedirect()->assertSessionHas('error', __('payment.error.sandbox'));
        $this->get("/physics/payment/paypal/$payment->id?token=ORDER1")->assertRedirect();
        Http::assertNothingSent();
    }

    public function test_without_an_account_nothing_is_sold(): void
    {
        app(PluginManager::class)->settings('paypal', $this->journal)->update(['secret' => '']);

        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()->assertDontSee('/payment"', false);
    }

    public function test_secrets_of_before_are_encrypted(): void
    {
        $stored = fn () => DB::table('plugin_settings')->where('plugin_name', 'paypalpayment')->where('setting_name', 'secret')->value('setting_value');
        $this->assertSame('hush', Crypt::decrypt($encrypted = $stored()));
        $migration = require base_path('vendor/pkp/plugins/paypal/database/migrations/2026_02_04_000501_encrypt_paypal_secrets.php');

        $migration->up();
        $this->assertSame($encrypted, $stored());
        $migration->down();
        $this->assertSame('hush', $stored());
        $migration->up();
        $this->assertSame('hush', Crypt::decrypt($stored()));
    }

    private function request(float $amount = 50): OpenPayment
    {
        return app(RequestPayment::class)->handle($this->journal, $this->reader, PaymentType::PurchaseSubscription, $this->subscription->id, new Price($amount, 'EUR'));
    }

    /** It remembers the order that was made, and what was paid. */
    private function answer(string $capture = 'COMPLETED'): void
    {
        Http::fake([
            '*/v1/oauth2/token' => Http::response(['access_token' => 'token', 'token_type' => 'Bearer', 'expires_in' => 32400]),
            '*/v2/checkout/orders' => function (Request $request) {
                $this->order = ['id' => 'ORDER1', 'status' => 'APPROVED', 'purchase_units' => $request['purchase_units']];

                return Http::response(['id' => 'ORDER1', 'status' => 'PAYER_ACTION_REQUIRED', 'links' => [
                    ['href' => 'https://api-m.sandbox.paypal.com/v2/checkout/orders/ORDER1', 'rel' => 'self', 'method' => 'GET'],
                    ['href' => 'https://www.sandbox.paypal.com/checkoutnow?token=ORDER1', 'rel' => 'payer-action', 'method' => 'GET'],
                ]]);
            },
            '*/v2/checkout/orders/ORDER1/capture' => function () use ($capture) {
                $this->order['status'] = 'COMPLETED';
                $this->order['purchase_units'][0]['payments'] = ['captures' => [['id' => 'C1', 'status' => $capture]]];

                return Http::response($this->order, 201);
            },
            '*/v2/checkout/orders/ORDER1' => fn () => Http::response($this->order),
        ]);
    }
}

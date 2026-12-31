<?php

namespace Tests\Feature\Site;

use App\Enums\PaymentType;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Actions\Payments\FulfillPayment;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Mail\Payments\PaymentAnnounced;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\ManualPayment;
use Pkp\Core\Payments\Price;
use Tests\Feature\Business\OnlineMethod;

final class PaymentPagesTest extends PageTestCase
{
    private User $reader;

    private Publication $publication;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->journal->update([
            'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true, 'payment_plugin_name' => ManualPayment::NAME,
            'manual_payment_instructions' => "IBAN <b>123</b>\nBank<script>alert(1)</script>", 'currency' => 'EUR',
            'contact_email' => 'contact@example.org', 'contact_name' => 'Contact',
        ]);
        $this->reader = $this->userWithRole(Role::Reader, $this->journal);
        $this->publication = $this->article(['title' => ['en' => 'On <i>salt</i>']]);
    }

    public function test_paying_by_bank_transfer(): void
    {
        $payment = $this->request();
        $url = "/physics/payment/pay/$payment->id";

        $this->visit($url)->assertRedirect('http://localhost/physics/en/login');
        $this->visit($url, $this->reader)->assertOk()
            ->assertSeeInOrder([__('payment.type.purchaseArticle'), 'On <i>salt</i>', '12.50 EUR', "IBAN <b>123</b>\nBank", __('payment.announce')], false)
            ->assertDontSee('alert(1)', false)
            ->assertDontSee(__('payment.payNow'));

        $this->followingRedirects()->post("$url/announcement")->assertOk()
            ->assertSee(__('payment.announced'))->assertSee('IBAN')->assertDontSee(__('payment.announce').'<', false);
        $this->post("$url/announcement")->assertRedirect();
        Mail::assertQueued(PaymentAnnounced::class, 1);
        $this->assertDatabaseEmpty('completed_payments');

        app(FulfillPayment::class)->handle($payment->id, app(ManualPayment::class));
        $this->visit($url, $this->reader)->assertOk()
            ->assertSee(__('payment.paymentReceived'))->assertSee('12.50 EUR')
            ->assertSee("http://localhost/physics/en/article/view/{$this->publication->submission_id}")
            ->assertDontSee('IBAN');
    }

    public function test_paying_at_a_provider(): void
    {
        app(Extensions::class)->add(PaymentMethod::class, OnlineMethod::class);
        $this->journal->update(['payment_plugin_name' => 'online']);
        $payment = $this->request();
        $url = "/physics/payment/pay/$payment->id";

        $this->visit($url, $this->reader)->assertOk()->assertSee(__('payment.payNow'))->assertDontSee('pay.example.org')->assertDontSee(__('payment.announce'));
        $this->post($url)->assertRedirect("https://pay.example.org/$payment->id?amount=12.50");
        $this->post("$url/announcement")->assertRedirect("http://localhost/physics/en/payment/pay/$payment->id")->assertSessionHas('error');
        $this->assertNull($payment->fresh()->date_announced);
    }

    public function test_what_cannot_be_paid_any_more(): void
    {
        $payment = $this->request();
        $url = "/physics/payment/pay/$payment->id";

        $this->journal->update(['payments_enabled' => false]);
        $this->visit($url, $this->reader)->assertOk()->assertSee(__('payment.error.notConfigured'))->assertDontSee('IBAN');
        $this->post("$url/announcement")->assertRedirect()->assertSessionHas('error', __('payment.error.notConfigured'));

        $this->journal->update(['payments_enabled' => true]);
        $payment->update(['expiry_date' => today()->subDay()]);
        $this->visit($url, $this->reader)->assertOk()->assertSee(__('payment.error.expired'))->assertDontSee('IBAN');
        $this->post("$url/announcement")->assertRedirect()->assertSessionHas('error', __('payment.error.expired'));
        Mail::assertNothingQueued();
    }

    public function test_the_payments_of_others_do_not_exist(): void
    {
        $payment = $this->request();
        $other = $this->userWithRole(Role::Manager, $this->journal);
        Journal::factory()->create(['path' => 'biology']);
        $url = "/physics/payment/pay/$payment->id";

        $this->visit($url, $other)->assertNotFound()->assertSee(__('payment.notOpen'))->assertDontSee('12.50');
        $this->post($url)->assertNotFound();
        $this->post("$url/announcement")->assertNotFound();
        $this->visit("/biology/payment/pay/$payment->id", $this->reader)->assertNotFound();
        $this->post("/biology/payment/pay/$payment->id/announcement")->assertNotFound();
        $this->visit('/physics/payment/pay/999999', $this->reader)->assertNotFound();
        $this->visit('/physics/payment/pay/abc', $this->reader)->assertNotFound();

        app(FulfillPayment::class)->handle($payment->id, app(ManualPayment::class));
        $this->visit($url, $other)->assertNotFound()->assertDontSee('12.50');
    }

    public function test_all_authors_can_pay_the_publication_fee(): void
    {
        [$first, $second] = User::factory()->count(2)->create()->all();
        foreach ([$first, $second] as $author) {
            $this->assign($author, $this->publication->submission, Role::Author);
        }
        $payment = $this->request($first, PaymentType::Publication);

        $this->visit("/physics/payment/pay/$payment->id", $second)->assertOk()->assertSee(__('payment.type.publication'))->assertSee('IBAN')
            ->assertSee("dashboard/mySubmissions?workflowSubmissionId={$this->publication->submission_id}");
        $this->visit("/physics/payment/pay/$payment->id", $this->reader)->assertNotFound();

        // The text cannot say "you": it may have been another author.
        $this->visit("/physics/payment/pay/$payment->id", $first)->assertOk()->assertSee(__('payment.announce'));
        $this->post("/physics/payment/pay/$payment->id/announcement")->assertRedirect("http://localhost/physics/en/payment/pay/$payment->id");
        $this->visit("/physics/payment/pay/$payment->id", $second)->assertOk()->assertSee('We were told on')->assertDontSee('You told us');

        app(FulfillPayment::class)->handle($payment->id, app(ManualPayment::class));
        $this->visit("/physics/payment/pay/$payment->id", $second)->assertOk()->assertSee(__('payment.paymentReceived'));

        CompletedPayment::query()->update(['amount' => 0]);
        $this->visit("/physics/payment/pay/$payment->id", $first)->assertOk()->assertSee(__('payment.waived'));
    }

    public function test_the_address_that_announced_a_payment_when_it_was_opened(): void
    {
        $payment = $this->request();

        $this->visit("/physics/payment/plugin/ManualPayment/notify/$payment->id", $this->reader)->assertRedirect("http://localhost/physics/en/payment/pay/$payment->id");
        $this->assertNull($payment->fresh()->date_announced);
    }

    private function request(?User $payer = null, PaymentType $type = PaymentType::PurchaseArticle): OpenPayment
    {
        return app(RequestPayment::class)->handle($this->journal, $payer ?? $this->reader, $type, $this->publication->submission_id, new Price(12.5, 'EUR'));
    }
}

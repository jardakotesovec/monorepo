<?php

namespace Tests\Feature\Site;

use App\Enums\SubscriptionStatus;
use App\Models\InstitutionalSubscription;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;

final class SubscriptionPagesTest extends PageTestCase
{
    private SubscriptionType $individual;

    private SubscriptionType $institutional;

    private User $reader;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->journal->update([
            'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true, 'payment_plugin_name' => 'ManualPayment',
            'manual_payment_instructions' => 'IBAN 123', 'currency' => 'EUR', 'purchase_article_fee' => 12.5,
            'subscription_name' => 'Sue <b>', 'subscription_email' => 'sue@example.org', 'subscription_additional_information' => ['en' => '<p>Ask us</p>'],
        ]);
        $this->individual = SubscriptionType::factory()->for($this->journal)->create(['name' => ['en' => 'Personal'], 'duration' => 18, 'membership' => true]);
        $this->institutional = SubscriptionType::factory()->institutional()->for($this->journal)->create(['name' => ['en' => 'Library']]);
        $this->reader = $this->userWithRole(Role::Reader, $this->journal);
    }

    public function test_what_the_journal_offers(): void
    {
        SubscriptionType::factory()->for($this->journal)->create(['name' => ['en' => 'Secret offer'], 'disable_public_display' => true]);
        SubscriptionType::factory()->create(['name' => ['en' => 'Of another journal']]);

        $this->visit('/physics/about/subscriptions')->assertOk()
            ->assertSee('Sue <b>')->assertSee('mailto:sue@example.org')->assertSee('<p>Ask us</p>', false)
            ->assertSeeInOrder(['Personal', 'Online · 1 year 6 months', '50.00 EUR', 'Library', '12.50 EUR'])
            ->assertSee("http://localhost/physics/en/user/purchaseSubscription/individual?type={$this->individual->id}")
            ->assertDontSee('Secret offer')->assertDontSee('Of another journal');
    }

    public function test_without_payments_readers_write_to_the_contact(): void
    {
        $this->journal->update(['payments_enabled' => false]);

        $this->visit('/physics/about/subscriptions')->assertOk()->assertSee('Personal')->assertDontSee('purchaseSubscription')->assertDontSee('12.50 EUR');
        $this->visit('/physics/user/purchaseSubscription/individual', $this->reader)->assertRedirect('http://localhost/physics/en/about/subscriptions')->assertSessionHas('error');
        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()->assertDontSee('purchaseSubscription');
    }

    public function test_a_journal_that_is_free_to_read_sells_none(): void
    {
        $this->journal->update(['publishing_mode' => PublishingMode::OpenAccess]);

        $this->visit('/physics/about/subscriptions')->assertNotFound();
        foreach (['subscriptions', 'purchaseSubscription/individual'] as $page) {
            $this->visit("/physics/user/$page", $this->reader)->assertNotFound();
        }
        $this->actingAs($this->reader)->post('/physics/user/purchaseSubscription/individual', ['typeId' => $this->individual->id, 'membership' => 'x'])->assertNotFound();
        $this->assertDatabaseEmpty('subscriptions');
    }

    public function test_visitors_sign_in_first(): void
    {
        foreach (['subscriptions', 'purchaseSubscription/individual', 'purchaseSubscription/institutional'] as $page) {
            $this->visit("/physics/user/$page")->assertRedirect('http://localhost/physics/en/login');
        }
        $this->flushSession();
        $this->post('/physics/user/purchaseSubscription/individual')->assertRedirect('http://localhost/physics/en/login');
    }

    public function test_a_person_subscribes(): void
    {
        $form = '/physics/user/purchaseSubscription/individual';
        $this->visit("$form?type={$this->individual->id}", $this->reader)->assertOk()
            ->assertSee("<option value=\"{$this->individual->id}\" selected>Personal – Online, 1 year 6 months, 50.00 EUR</option>", false)
            ->assertDontSee('Library')
            ->assertDontSee('institution[name]', false);

        $this->from($form)->post($form, ['typeId' => $this->institutional->id])->assertRedirect($form)->assertSessionHasErrors('typeId');
        $this->from($form)->post($form, ['typeId' => $this->individual->id])->assertRedirect($form)->assertSessionHasErrors('membership');
        $this->assertDatabaseEmpty('subscriptions');

        $this->post($form, ['typeId' => $this->individual->id, 'membership' => 'IEEE 7'])
            ->assertRedirect('http://localhost/physics/en/payment/pay/'.($payment = OpenPayment::sole())->id);
        $this->assertSame([$this->reader->id, '50.00'], [$payment->user_id, $payment->price()->amount]);
        $this->assertSame(['IEEE 7', SubscriptionStatus::AwaitingManualPayment], [Subscription::sole()->membership, Subscription::sole()->status]);

        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()
            ->assertSeeInOrder(['Personal', 'IEEE 7', __('subscriptions.status.awaitingManualPayment'), __('payment.payNow')]);
        $this->post('/physics/user/subscriptions/'.Subscription::sole()->id.'/payment')->assertRedirect("http://localhost/physics/en/payment/pay/$payment->id");
    }

    public function test_somebody_subscribes_for_an_institution(): void
    {
        $form = '/physics/user/purchaseSubscription/institutional';
        $values = ['typeId' => $this->institutional->id, 'institution' => ['name' => 'City Library', 'mailingAddress' => "Street 1\nTown", 'domain' => '', 'ipRanges' => '']];
        $this->visit($form, $this->reader)->assertOk()->assertSee('name="institution[ipRanges]"', false);

        $this->from($form)->post($form, [...$values, 'institution' => ['name' => '', 'domain' => '', 'ipRanges' => '']])->assertSessionHasErrors(['institution.name', 'institution.domain']);
        $this->from($form)->post($form, $values)->assertSessionHasErrors('institution.domain');
        $values['institution']['ipRanges'] = "10.0.0.1 - 10.0.0.9\nnonsense";
        $this->from($form)->followingRedirects()->post($form, $values)->assertOk()->assertSee("10.0.0.1 - 10.0.0.9\nnonsense")->assertSee('Street 1')->assertSee('id="institution-ipRanges-error"', false);

        $values['institution']['ipRanges'] = "10.0.0.1 - 10.0.0.9\r\n\r\n 192.168.1.0/24 ";
        $this->post($form, $values)->assertRedirect('http://localhost/physics/en/payment/pay/'.OpenPayment::sole()->id);
        $this->assertSame(['10.0.0.1 - 10.0.0.9', '192.168.1.0/24'], Institution::sole()->ipRanges->pluck('ip_string')->all());
        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()->assertSeeInOrder(['City Library', 'Library']);
    }

    public function test_a_field_of_the_wrong_kind_is_an_error_and_no_crash(): void
    {
        $form = '/physics/user/purchaseSubscription/institutional';
        $this->actingAs($this->reader);

        foreach ([['typeId' => ['x']], ['typeId' => $this->institutional->id, 'institution' => 'x'], ['typeId' => $this->institutional->id, 'institution' => ['name' => ['x'], 'ipRanges' => [['x']]]]] as $input) {
            $this->from($form)->post($form, $input)->assertRedirect($form)->assertSessionHasErrors();
            $this->get($form)->assertOk();
        }
    }

    public function test_a_subscription_is_renewed_and_not_bought_twice(): void
    {
        $subscription = Subscription::factory()->for($this->journal)->create(['user_id' => $this->reader->id, 'type_id' => $this->individual->id]);

        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()
            ->assertSee(__('user.subscriptions.expires', ['date' => $subscription->date_end->format('Y-m-d')]))
            ->assertSee(__('payment.subscription.renew'))
            ->assertDontSee('purchaseSubscription/individual');
        $this->visit('/physics/user/purchaseSubscription/individual', $this->reader)->assertRedirect('http://localhost/physics/en/user/subscriptions');
        $this->post('/physics/user/purchaseSubscription/individual', ['typeId' => $this->individual->id, 'membership' => 'x'])
            ->assertRedirect('http://localhost/physics/en/user/subscriptions')->assertSessionHas('error');
        $this->assertDatabaseEmpty('queued_payments');

        $this->post("/physics/user/subscriptions/$subscription->id/payment")->assertRedirect('http://localhost/physics/en/payment/pay/'.OpenPayment::sole()->id);

        $subscription->update(['date_start' => today()->subYears(2), 'date_end' => today()->subYear()]);
        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()->assertSee('subscription_disabled')->assertSee('purchaseSubscription/individual');
    }

    public function test_what_cannot_be_paid(): void
    {
        $subscription = Subscription::factory()->for($this->journal)->create(['user_id' => $this->reader->id, 'type_id' => $this->individual->id, 'status' => SubscriptionStatus::NeedsApproval]);

        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()->assertSee(__('user.subscriptions.status.needsApprovalDescription'))->assertDontSee("subscriptions/$subscription->id/payment");
        $this->post("/physics/user/subscriptions/$subscription->id/payment")->assertRedirect('http://localhost/physics/en/user/subscriptions')->assertSessionHas('error');
        $this->assertDatabaseEmpty('queued_payments');
    }

    public function test_subscriptions_of_others_and_of_other_journals_are_not_there(): void
    {
        $other = Journal::factory()->create(['path' => 'biology', 'publishing_mode' => PublishingMode::Subscription]);
        $theirs = Subscription::factory()->for($this->journal)->create(['type_id' => $this->individual->id]);
        $elsewhere = Subscription::factory()->for($other)->create(['user_id' => $this->reader->id]);

        $this->visit('/physics/user/subscriptions', $this->reader)->assertOk()->assertDontSee('/payment')->assertDontSee($elsewhere->type->name->best());
        $this->post("/physics/user/subscriptions/$theirs->id/payment")->assertNotFound();
        $this->post("/physics/user/subscriptions/$elsewhere->id/payment")->assertNotFound();
    }

    public function test_what_is_free_begins_at_once(): void
    {
        $this->individual->update(['cost' => 0, 'membership' => false]);

        $this->actingAs($this->reader)->post('/physics/user/purchaseSubscription/individual', ['typeId' => $this->individual->id])
            ->assertRedirect('http://localhost/physics/en/user/subscriptions')->assertSessionHas('status');
        $this->assertSame(SubscriptionStatus::Active, Subscription::sole()->status);
    }

    public function test_the_addresses_of_before(): void
    {
        foreach (['payPurchaseSubscription/individual/3', 'completePurchaseSubscription/institutional/3', 'payRenewSubscription/individual/3', 'payMembership', 'purchaseSubscription/individual/3'] as $path) {
            $this->visit("/physics/user/$path", $this->reader)->assertRedirect('http://localhost/physics/en/user/subscriptions');
        }
        $this->assertDatabaseEmpty('queued_payments');
    }

    public function test_the_number_of_queries_does_not_grow(): void
    {
        $add = fn () => InstitutionalSubscription::factory()->create([
            'subscription_id' => Subscription::factory()->for($this->journal)->create(['user_id' => $this->reader->id, 'type_id' => $this->institutional->id])->id,
        ]);
        $count = function (): int {
            $queries = 0;
            $this->app['db']->listen(function () use (&$queries) {
                $queries++;
            });
            $this->visit('/physics/user/subscriptions', $this->reader)->assertOk();

            return $queries;
        };

        $add();
        $count();
        $before = $count();
        array_map($add, range(1, 4));

        $this->assertSame($before, $count());
        $this->assertLessThan(35, $before);
    }
}

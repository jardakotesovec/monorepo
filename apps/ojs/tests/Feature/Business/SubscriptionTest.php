<?php

namespace Tests\Feature\Business;

use App\Actions\Subscriptions\AnnounceOpenAccess;
use App\Actions\Subscriptions\SendExpiryReminders;
use App\Enums\IssueAccess;
use App\Enums\SubscriptionStatus;
use App\Mail\News\IssueOpenToRead;
use App\Mail\Subscriptions\SubscriptionCreated;
use App\Mail\Subscriptions\SubscriptionExpired;
use App\Mail\Subscriptions\SubscriptionExpiredLastNotice;
use App\Mail\Subscriptions\SubscriptionExpiresSoon;
use App\Models\InstitutionalSubscription;
use App\Models\Issue;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private SubscriptionType $individual;

    private SubscriptionType $institutional;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Mail::fake();
        $this->journal = Journal::factory()->create([
            'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true,
            'payment_plugin_name' => 'ManualPayment', 'manual_payment_instructions' => 'IBAN', 'currency' => 'EUR',
        ]);
        $this->individual = SubscriptionType::factory()->for($this->journal)->create();
        $this->institutional = SubscriptionType::factory()->institutional()->for($this->journal)->create();
        $this->url = "/api/v2/journals/{$this->journal->path}";
    }

    public function test_types(): void
    {
        $this->actAs(Role::SubscriptionManager);

        $id = $this->postJson("$this->url/subscriptionTypes", [
            'name' => ['en' => 'Student'], 'cost' => '10.50', 'currency' => 'EUR', 'duration' => 6, 'format' => 'online', 'needsMembership' => true,
        ])->assertCreated()->assertJson(['data' => ['cost' => '10.50', 'duration' => 6, 'needsMembership' => true, 'isInstitutional' => false]])->json('data.id');
        $this->patchJson("$this->url/subscriptionTypes/$id", ['cost' => 0, 'duration' => null])->assertOk()->assertJsonPath('data.cost', '0.00')->assertJsonPath('data.duration', null);
        $this->putJson("$this->url/subscriptionTypes/order", ['subscriptionTypeIds' => [$id, $this->institutional->id, $this->individual->id]])->assertNoContent();
        $this->getJson("$this->url/subscriptionTypes")->assertJsonPath('data.*.id', [$id, $this->institutional->id, $this->individual->id]);

        $currencies = $this->getJson("$this->url/currencies")->assertOk()->assertJsonPath('meta.default', 'EUR')->json('data');
        $this->assertContains(['code' => 'CZK', 'name' => 'Czech Koruna'], $currencies);
        $this->assertNotContains('CSK', array_column($currencies, 'code'));

        $this->postJson("$this->url/subscriptionTypes", ['name' => ['en' => 'X'], 'cost' => -1, 'currency' => 'XXXX', 'format' => 'smoke'])
            ->assertUnprocessable()->assertJsonValidationErrors(['cost', 'currency', 'format']);
        $foreign = SubscriptionType::factory()->create();
        $this->getJson("$this->url/subscriptionTypes/$foreign->id")->assertNotFound();
        $this->putJson("$this->url/subscriptionTypes/order", ['subscriptionTypeIds' => [$foreign->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
    }

    public function test_a_type_with_subscriptions_keeps_its_kind_and_takes_them_along(): void
    {
        $this->actAs(Role::SubscriptionManager);
        $subscription = $this->subscribe();

        $this->patchJson("$this->url/subscriptionTypes/{$this->individual->id}", ['isInstitutional' => true])->assertUnprocessable();
        $this->getJson("$this->url/subscriptionTypes/{$this->individual->id}")->assertJsonPath('data.subscriptionCount', 1);
        $this->deleteJson("$this->url/subscriptionTypes/{$this->individual->id}")->assertNoContent();
        $this->assertModelMissing($subscription);
    }

    public function test_an_individual_subscription(): void
    {
        $this->travelTo('2026-02-01');
        $this->actAs(Role::SubscriptionManager);
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $values = ['typeId' => $this->individual->id, 'userId' => $user->id, 'status' => 'active', 'startDate' => '2026-01-01', 'endDate' => '2026-12-31', 'notes' => 'Paid cash'];
        $id = $this->postJson("$this->url/subscriptions", $values)->assertCreated()
            ->assertJson(['data' => ['user' => ['id' => $user->id], 'status' => 'active', 'endDate' => '2026-12-31', 'hasEnded' => false]])->json('data.id');
        $this->postJson("$this->url/subscriptions", $values)->assertUnprocessable()->assertJsonValidationErrors('userId');
        $this->patchJson("$this->url/subscriptions/$id", ['status' => 'needsInformation'])->assertOk()->assertJsonPath('data.notes', 'Paid cash');
        $this->postJson("$this->url/subscriptions/$id/renew")->assertOk()->assertJsonPath('data.endDate', '2027-12-31')->assertJsonPath('data.startDate', '2026-01-01');
        $this->deleteJson("$this->url/subscriptions/$id")->assertNoContent();
        Mail::assertNothingQueued();
    }

    public function test_what_a_subscription_needs(): void
    {
        $this->actAs(Role::SubscriptionManager);
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $try = fn (array $values) => $this->postJson("$this->url/subscriptions", [
            'typeId' => $this->individual->id, 'userId' => $user->id, 'status' => 'active',
            'startDate' => today()->toDateString(), 'endDate' => today()->addYear()->toDateString(), ...$values,
        ])->assertUnprocessable();

        $try(['endDate' => null])->assertJsonValidationErrors('endDate');
        $try(['endDate' => today()->subDay()->toDateString()])->assertJsonValidationErrors('endDate');
        $try(['endDate' => today()->addYears(12)->toDateString()])->assertJsonValidationErrors('endDate');
        $try(['userId' => User::factory()->create()->id])->assertJsonValidationErrors('userId');
        $try(['typeId' => SubscriptionType::factory()->create()->id])->assertJsonValidationErrors('typeId');
        $try(['typeId' => $this->institutional->id])->assertJsonValidationErrors('institutionId');
        $try(['typeId' => $this->institutional->id, 'institutionId' => Institution::factory()->create()->id])->assertJsonValidationErrors('institutionId');
        $try(['typeId' => $this->institutional->id, 'institutionId' => Institution::factory()->for($this->journal)->create()->id])->assertJsonValidationErrors('domain');
        $try(['typeId' => $this->institutional->id, 'institutionId' => Institution::factory()->for($this->journal)->create()->id, 'domain' => 'com'])->assertJsonValidationErrors('domain');
        $try(['notify' => true])->assertJsonValidationErrors('notify');
        $this->individual->forceFill(['membership' => true])->save();
        $try([])->assertJsonValidationErrors('membership');
        $this->individual->forceFill(['membership' => false, 'duration' => null])->save();
        $try([])->assertJsonValidationErrors(['startDate', 'endDate']);
    }

    public function test_the_price_of_one_type_does_not_buy_another(): void
    {
        $cheap = SubscriptionType::factory()->for($this->journal)->create(['cost' => 5, 'duration' => 1]);
        $this->individual->forceFill(['cost' => 500, 'duration' => 12])->save();
        Sanctum::actingAs($reader = User::factory()->create());

        $first = $this->postJson("$this->url/me/subscriptions", ['typeId' => $cheap->id])->assertCreated()->json('data.openPaymentId');
        $second = $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertCreated()->json('data.openPaymentId');
        $this->assertSame([$second], OpenPayment::query()->pluck('queued_payment_id')->all());
        $this->assertNotSame($first, $second);
        $this->getJson("$this->url/me/openPayments/$first")->assertNotFound();

        // They say that they have paid. Now it cannot become something else.
        $this->postJson("$this->url/me/openPayments/$second/announce")->assertOk();
        $this->postJson("$this->url/me/subscriptions", ['typeId' => $cheap->id])->assertConflict()->assertJsonPath('code', 'payment_announced');
        $subscription = Subscription::query()->where('user_id', $reader->id)->sole();
        $this->assertSame($this->individual->id, $subscription->type_id);

        // An offer to renew the old type is worth nothing for the new one.
        $subscription->forceFill(['type_id' => $cheap->id, 'status' => SubscriptionStatus::Active, 'date_end' => today()->addMonth()])->save();
        OpenPayment::query()->delete();
        $renewal = $this->postJson("$this->url/me/subscriptions/$subscription->id/payment")->assertSuccessful()->json('data.openPaymentId');
        $this->actAs(Role::SubscriptionManager);
        $this->giveRole($reader, Role::Reader, $this->journal);
        $this->patchJson("$this->url/subscriptions/$subscription->id", ['notes' => 'Nice', 'startDate' => today()->toDateString(), 'endDate' => today()->addMonth()->toDateString()])->assertOk();
        $this->assertModelExists(OpenPayment::findOrFail($renewal));
        $this->patchJson("$this->url/subscriptions/$subscription->id", ['typeId' => $this->individual->id])->assertOk();
        $this->assertSame(0, OpenPayment::query()->count());
    }

    public function test_an_institutional_subscription(): void
    {
        $this->journal->forceFill(['subscription_name' => 'Sue', 'subscription_email' => 'sue@example.org'])->save();
        $this->actAs(Role::SubscriptionManager);
        $user = $this->userWithRole(Role::Reader, $this->journal);
        $institution = Institution::factory()->for($this->journal)->create(['name' => ['en' => 'Library']]);

        $id = $this->postJson("$this->url/subscriptions", [
            'typeId' => $this->institutional->id, 'userId' => $user->id, 'status' => 'active', 'institutionId' => $institution->id,
            'domain' => 'library.example.org', 'mailingAddress' => 'Street 1', 'notify' => true,
            'startDate' => today()->toDateString(), 'endDate' => today()->addYear()->toDateString(),
        ])->assertCreated()->assertJson(['data' => ['institution' => ['name' => ['en' => 'Library']], 'domain' => 'library.example.org']])->json('data.id');

        Mail::assertQueued(SubscriptionCreated::class, fn (SubscriptionCreated $mail) => $mail->hasTo($user->email));
        $this->patchJson("$this->url/subscriptions/$id", ['mailingAddress' => 'Street 2'])->assertOk()
            ->assertJsonPath('data.domain', 'library.example.org')->assertJsonPath('data.mailingAddress', 'Street 2');
        $this->patchJson("$this->url/subscriptions/$id", ['domain' => null])->assertUnprocessable();
        $this->patchJson("$this->url/subscriptions/$id", ['typeId' => $this->individual->id])->assertUnprocessable();
    }

    public function test_the_list_and_its_filters(): void
    {
        $this->actAs(Role::SubscriptionManager);
        $first = $this->subscribe(['reference_number' => 'R-77']);
        $second = $this->subscribeInstitution(['domain' => 'uni.example.org']);
        Subscription::factory()->create();
        $ids = fn (string $query) => array_column($this->getJson("$this->url/subscriptions?$query")->assertOk()->json('data'), 'id');

        $this->assertEqualsCanonicalizing([$first->id, $second->subscription_id], $ids(''));
        $this->assertSame([$second->subscription_id], $ids('isInstitutional=true'));
        $this->assertSame([$first->id], $ids('search=r-77'));
        $this->assertSame([$second->subscription_id], $ids('search=uni.example'));
        $this->assertSame([$first->id], $ids('search='.$first->user->username));
        $this->assertSame([], $ids('status=needsApproval'));
        $this->assertStringContainsString('uni.example.org', $this->get("$this->url/subscriptions", ['Accept' => 'text/csv'])->assertOk()->streamedContent());
    }

    public function test_the_list_needs_the_same_number_of_queries_for_many(): void
    {
        $this->actAs(Role::SubscriptionManager);
        $count = fn () => count($this->queriesOf(fn () => $this->getJson("$this->url/subscriptions")->assertOk()));
        $this->subscribe();
        $this->subscribeInstitution();
        $count();
        $few = $count();
        $this->subscribe();
        $this->subscribeInstitution();

        $this->assertSame($few, $count());
    }

    public function test_only_subscription_managers_and_managers_have_access(): void
    {
        $subscription = $this->subscribe();

        foreach ([[Role::Manager, 200], [Role::SectionEditor, 403], [Role::Reader, 403]] as [$role, $status]) {
            $this->actAs($role);

            foreach (['subscriptions', "subscriptions/$subscription->id", 'subscriptionTypes', 'subscriptionPolicies', 'fees', 'possibleSubscribers?search=xx'] as $path) {
                $this->getJson("$this->url/$path")->assertStatus($status);
            }
        }

        $this->actAs(Role::SubscriptionManager);
        $foreign = Subscription::factory()->create();
        $this->getJson("$this->url/subscriptions/$foreign->id")->assertNotFound();
        $this->deleteJson("$this->url/subscriptions/$foreign->id")->assertNotFound();
    }

    public function test_policies_and_fees(): void
    {
        $this->actAs(Role::SubscriptionManager);

        $this->patchJson("$this->url/subscriptionPolicies", ['subscriptionName' => 'Sue'])->assertUnprocessable()
            ->assertJsonValidationErrors(['subscriptionEmail', 'subscriptionMailingAddress']);
        $this->patchJson("$this->url/subscriptionPolicies", [
            'subscriptionName' => 'Sue', 'subscriptionEmail' => 'sue@example.org', 'subscriptionMailingAddress' => 'Street', 'numWeeksBeforeSubscriptionExpiryReminder' => 2,
        ])->assertOk()->assertJsonPath('data.numWeeksBeforeSubscriptionExpiryReminder', 2);
        $this->patchJson("$this->url/subscriptionPolicies", ['numWeeksBeforeSubscriptionExpiryReminder' => 9])->assertUnprocessable();
        $this->patchJson("$this->url/subscriptionPolicies", ['name' => ['en' => 'Hacked']])->assertUnprocessable();

        $this->patchJson("$this->url/fees", ['publicationFee' => '99.90', 'restrictOnlyPdf' => true])->assertOk()
            ->assertJson(['data' => ['publicationFee' => '99.90', 'restrictOnlyPdf' => true, 'isPaymentPossible' => true]]);
        $this->patchJson("$this->url/fees", ['publicationFee' => -1])->assertUnprocessable();
    }

    public function test_possible_subscribers(): void
    {
        $this->actAs(Role::SubscriptionManager);
        $this->giveRole($user = User::factory()->create(['username' => 'adaqz']), Role::Reader, $this->journal);
        User::factory()->create(['username' => 'adaqzm']);

        $this->getJson("$this->url/possibleSubscribers?search=adaqz")->assertOk()->assertJsonPath('data.*.id', [$user->id]);
    }

    public function test_the_offer_is_public(): void
    {
        SubscriptionType::factory()->for($this->journal)->create(['disable_public_display' => true]);

        $this->getJson("$this->url/subscriptionOffer")->assertOk()->assertJsonCount(2, 'data.types')->assertJsonPath('data.canBuyOnline', true);
        $this->journal->forceFill(['payments_enabled' => false])->save();
        $this->getJson("$this->url/subscriptionOffer")->assertJsonPath('data.canBuyOnline', false);
        $this->journal->forceFill(['enabled' => false])->save();
        $this->getJson("$this->url/subscriptionOffer")->assertUnauthorized();
    }

    public function test_a_reader_subscribes_and_renews(): void
    {
        $reader = $this->actAs(Role::Reader);

        $payment = $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertCreated()->json('data.openPaymentId');
        $this->getJson("$this->url/me/subscriptions")->assertOk()
            ->assertJson(['data' => [['status' => 'awaitingManualPayment', 'can' => ['pay' => true, 'renew' => false]]]]);
        // A second click changes nothing.
        $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertCreated()->assertJsonPath('data.openPaymentId', $payment);

        $this->actAs(Role::SubscriptionManager);
        $this->postJson("$this->url/openPayments/$payment/confirm")->assertSuccessful();
        $subscription = Subscription::sole();
        $this->assertSame(SubscriptionStatus::Active, $subscription->status);

        Sanctum::actingAs($reader);
        $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertConflict()->assertJsonPath('code', 'subscription_exists');
        $payment = $this->postJson("$this->url/me/subscriptions/$subscription->id/payment")->assertCreated()->json('data.openPaymentId');
        $this->actAs(Role::SubscriptionManager);
        $this->postJson("$this->url/openPayments/$payment/confirm")->assertSuccessful();
        $this->assertSame(today()->addYears(2)->toDateString(), $subscription->refresh()->date_end->toDateString());
        $this->assertSame(2, CompletedPayment::count());
    }

    public function test_a_reader_subscribes_for_an_institution(): void
    {
        $this->actAs(Role::Reader);
        $values = ['typeId' => $this->institutional->id, 'institution' => [
            'name' => 'Library', 'mailingAddress' => 'Street 1', 'ipRanges' => ['10.0.0.1 - 10.0.0.9'],
        ]];

        $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->institutional->id])->assertUnprocessable()->assertJsonValidationErrors('institution');
        $this->postJson("$this->url/me/subscriptions", [...$values, 'institution' => ['name' => 'Library', 'mailingAddress' => 'Street 1']])->assertUnprocessable()->assertJsonValidationErrors('institution.domain');
        $this->postJson("$this->url/me/subscriptions", [...$values, 'institution' => [...$values['institution'], 'ipRanges' => ['nonsense']]])->assertUnprocessable();
        $payment = $this->postJson("$this->url/me/subscriptions", $values)->assertCreated()->json('data.openPaymentId');
        $this->postJson("$this->url/me/subscriptions", $values)->assertCreated();
        $this->assertDatabaseCount('institutions', 1);

        $this->actAs(Role::SubscriptionManager);
        $this->postJson("$this->url/openPayments/$payment/confirm")->assertSuccessful();
        $this->assertSame(SubscriptionStatus::NeedsApproval, Subscription::query()->orderBy('subscription_id')->first()->status);
    }

    public function test_what_readers_cannot_subscribe_to(): void
    {
        $this->actAs(Role::Reader);
        $hidden = SubscriptionType::factory()->for($this->journal)->create(['disable_public_display' => true]);

        $this->postJson("$this->url/me/subscriptions", ['typeId' => $hidden->id])->assertUnprocessable();
        $this->postJson("$this->url/me/subscriptions", ['typeId' => SubscriptionType::factory()->create()->id])->assertUnprocessable();
        $this->postJson("$this->url/me/subscriptions/{$this->subscribe()->id}/payment")->assertNotFound();
        $this->journal->forceFill(['payments_enabled' => false])->save();
        $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertConflict()->assertJsonPath('code', 'payments_disabled');
    }

    public function test_a_subscription_without_a_price_begins_at_once(): void
    {
        $this->individual->forceFill(['cost' => 0])->save();
        $this->actAs(Role::Reader);

        $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertCreated()->assertJsonPath('data.openPaymentId', null);

        $this->assertSame(SubscriptionStatus::Active, Subscription::sole()->status);
        $this->assertSame(0, OpenPayment::count());
    }

    public function test_whoever_waits_for_a_decision_cannot_buy_around_it(): void
    {
        $reader = $this->actAs(Role::Reader);
        $subscription = $this->subscribe(['user_id' => $reader->id, 'status' => SubscriptionStatus::NeedsApproval]);
        $buy = fn () => $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id]);

        foreach ([SubscriptionStatus::NeedsApproval, SubscriptionStatus::NeedsInformation, SubscriptionStatus::Other] as $status) {
            $subscription->forceFill(['status' => $status])->save();
            $buy()->assertConflict()->assertJsonPath('code', 'subscription_exists');
            $this->assertSame($status, $subscription->refresh()->status);
        }

        $subscription->forceFill(['status' => SubscriptionStatus::Active, 'date_end' => today()->subDay()])->save();
        $buy()->assertCreated();
        $this->assertSame(SubscriptionStatus::AwaitingManualPayment, $subscription->refresh()->status);
    }

    public function test_a_journal_that_is_free_to_read_sells_nothing(): void
    {
        $this->journal->forceFill(['publishing_mode' => PublishingMode::OpenAccess])->save();
        $this->actAs(Role::Reader);

        $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertConflict();
        $this->assertDatabaseEmpty('subscriptions');
    }

    public function test_a_request_for_payment_ends_with_what_it_is_for(): void
    {
        $manager = $this->userWithRole(Role::SubscriptionManager, $this->journal);
        $buy = function (): Subscription {
            Subscription::query()->delete();
            $this->actAs(Role::Reader);
            $this->postJson("$this->url/me/subscriptions", ['typeId' => $this->individual->id])->assertCreated();
            $this->assertDatabaseCount('queued_payments', 1);

            return Subscription::sole();
        };

        $url = "$this->url/subscriptions/{$buy()->id}";
        Sanctum::actingAs($manager);
        $this->patchJson($url, ['referenceNumber' => 'A1'])->assertOk();
        $this->assertDatabaseCount('queued_payments', 1);
        $this->patchJson($url, ['status' => 'active', 'startDate' => today()->toDateString(), 'endDate' => today()->addYear()->toDateString()])->assertOk();
        $this->assertDatabaseEmpty('queued_payments');

        $id = $buy()->id;
        Sanctum::actingAs($manager);
        $this->deleteJson("$this->url/subscriptions/$id")->assertNoContent();
        $this->assertDatabaseEmpty('queued_payments');

        $buy();
        Sanctum::actingAs($manager);
        $this->deleteJson("$this->url/subscriptionTypes/{$this->individual->id}")->assertNoContent();
        $this->assertDatabaseEmpty('queued_payments');
    }

    public function test_a_subscription_keeps_an_institution_that_was_deleted(): void
    {
        $this->actAs(Role::SubscriptionManager);
        $subscription = $this->subscribeInstitution();
        $this->deleteJson("$this->url/institutions/$subscription->institution_id")->assertNoContent();
        $values = ['typeId' => $this->institutional->id, 'institutionId' => $subscription->institution_id, 'notes' => '<p>By <b>letter</b><script>x</script></p>'];

        $this->patchJson("$this->url/subscriptions/$subscription->subscription_id", $values)->assertOk()
            ->assertJsonPath('data.institution.id', $subscription->institution_id)
            ->assertJsonPath('data.notes', fn (string $notes) => str_contains($notes, 'letter') && ! str_contains($notes, 'script'));

        // But it is not given to others.
        $other = $this->subscribeInstitution();
        $this->patchJson("$this->url/subscriptions/$other->subscription_id", ['institutionId' => $subscription->institution_id])
            ->assertUnprocessable()->assertJsonValidationErrors('institutionId');
    }

    public function test_subscriptions_are_found_by_the_network(): void
    {
        $this->actAs(Role::SubscriptionManager);
        $subscription = $this->subscribeInstitution();
        $this->subscribeInstitution();
        InstitutionIpRange::fromText('195.113.7.*')->forceFill(['institution_id' => $subscription->institution_id])->save();

        $this->getJson("$this->url/subscriptions?search=195.113.7")->assertOk()->assertJsonPath('data.*.id', [$subscription->subscription_id]);
    }

    public function test_reminders_go_out_once(): void
    {
        $this->journal->forceFill([
            'num_months_before_subscription_expiry_reminder' => 1, 'num_weeks_before_subscription_expiry_reminder' => 1,
            'num_weeks_after_subscription_expiry_reminder' => 2, 'num_months_after_subscription_expiry_reminder' => 1,
        ])->save();
        $this->subscribe(['date_end' => '2026-03-31']);
        $run = function (string $day) {
            $this->travelTo("$day 08:00");
            app(SendExpiryReminders::class)->handle();
        };

        $run('2026-02-27');
        Mail::assertNothingQueued();
        $run('2026-02-28');
        $run('2026-02-28');
        $run('2026-03-01');
        Mail::assertQueued(SubscriptionExpiresSoon::class, 1);
        // Two days late, because nothing ran on the 24th.
        $run('2026-03-26');
        Mail::assertQueued(SubscriptionExpiresSoon::class, 2);
        $run('2026-04-14');
        Mail::assertQueued(SubscriptionExpired::class, 1);
        $run('2026-04-30');
        $run('2026-05-01');
        Mail::assertQueued(SubscriptionExpiredLastNotice::class, 1);
        Mail::assertQueuedCount(4);
    }

    public function test_nobody_is_reminded_of_what_ended_long_ago_or_never_ends(): void
    {
        $this->journal->forceFill(['num_weeks_after_subscription_expiry_reminder' => 1])->save();
        $this->subscribe(['date_end' => today()->subMonth()]);
        $this->subscribe(['date_end' => today()->subWeek(), 'status' => SubscriptionStatus::Other]);
        $this->subscribe(['date_end' => today()->subWeek(), 'type_id' => SubscriptionType::factory()->neverExpiring()->for($this->journal)->create()->id]);

        app(SendExpiryReminders::class)->handle();

        Mail::assertNothingQueued();
    }

    public function test_readers_hear_of_open_access_once(): void
    {
        $this->journal->forceFill(['enable_open_access_notification' => true])->save();
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        Issue::factory()->published()->for($this->journal)->create(['access_status' => IssueAccess::Subscription, 'open_access_date' => today()]);
        Issue::factory()->published()->for($this->journal)->create(['access_status' => IssueAccess::Subscription, 'open_access_date' => today()->addDay()]);
        Issue::factory()->published()->for($this->journal)->create(['access_status' => IssueAccess::Subscription, 'open_access_date' => today()->subYear()]);

        app(AnnounceOpenAccess::class)->handle();
        app(AnnounceOpenAccess::class)->handle();

        Mail::assertQueued(IssueOpenToRead::class, 1);
        Mail::assertQueued(IssueOpenToRead::class, fn (IssueOpenToRead $mail) => $mail->hasTo($reader->email));
    }

    private function actAs(Role $role): User
    {
        return tap($this->userWithRole($role, $this->journal), fn (User $user) => Sanctum::actingAs($user));
    }

    /** @param array<string, mixed> $attributes */
    private function subscribe(array $attributes = []): Subscription
    {
        return Subscription::factory()->for($this->journal)->for($this->individual, 'type')->create($attributes);
    }

    /** @param array<string, mixed> $attributes */
    private function subscribeInstitution(array $attributes = []): InstitutionalSubscription
    {
        $institution = Institution::factory()->for($this->journal)->create();
        InstitutionIpRange::factory()->for($institution)->create();

        return InstitutionalSubscription::factory()->create([
            'subscription_id' => Subscription::factory()->for($this->journal)->for($this->institutional, 'type')->create()->id,
            'institution_id' => $institution->id, ...$attributes,
        ]);
    }
}

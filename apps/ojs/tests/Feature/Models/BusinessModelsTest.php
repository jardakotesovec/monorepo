<?php

namespace Tests\Feature\Models;

use App\Enums\PaymentType;
use App\Enums\SubscriptionFormat;
use App\Enums\SubscriptionStatus;
use App\Enums\UsageType;
use App\Models\InstitutionalSubscription;
use App\Models\Issue;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\OaiResumptionToken;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFulltext;
use Pkp\Core\Models\SubmissionGeoMetric;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Models\Tombstone;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentData;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class BusinessModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_subscription_type_has_typed_columns_and_fields(): void
    {
        $type = SubscriptionType::factory()->institutional()->create([
            'cost' => 12.5,
            'format' => SubscriptionFormat::PrintAndOnline,
            'name' => ['en' => 'Library', 'fr_CA' => 'Bibliothèque'],
            'description' => ['en' => '<p>All issues</p><script>x</script>'],
        ])->fresh();

        $this->assertSame('12.50', $type->cost);
        $this->assertSame(SubscriptionFormat::PrintAndOnline, $type->format);
        $this->assertTrue($type->institutional);
        $this->assertFalse($type->disable_public_display);
        $this->assertSame('Bibliothèque', $type->name->in('fr_CA'));
        $this->assertSame('<p>All issues</p>', $type->description->in('en'));
        $this->assertFalse($type->neverExpires());
        $this->assertTrue($type->context->subscriptionTypes->contains($type));
    }

    public function test_subscription_grants_access_while_it_is_active_online_and_in_its_time(): void
    {
        $journal = Journal::factory()->create();
        $subscription = fn (array $attributes = [], array $type = []) => Subscription::factory()->for($journal)
            ->for(SubscriptionType::factory()->for($journal)->state($type), 'type')->create($attributes)->id;

        $granting = [
            $subscription(),
            $subscription(type: ['format' => SubscriptionFormat::PrintAndOnline]),
            $subscription(['date_start' => null, 'date_end' => null], ['duration' => null]),
            $subscription(['date_end' => today()]),
        ];
        $subscription(['status' => SubscriptionStatus::AwaitingManualPayment]);
        $subscription(type: ['format' => SubscriptionFormat::Print]);
        $subscription(['date_start' => today()->addDay()]);
        $subscription(['date_start' => null, 'date_end' => null]);
        $ended = $subscription(['date_end' => today()->subDay()->endOfDay()]);

        $this->assertEqualsCanonicalizing($granting, $journal->subscriptions()->grantsAccess()->pluck('subscription_id')->all());
        $this->assertTrue(Subscription::grantsAccess(today()->subDays(10))->whereKey($ended)->exists());
        $this->assertFalse(Subscription::grantsAccess(today())->whereKey($ended)->exists());
        $this->assertTrue(Subscription::findOrFail($ended)->hasEnded());
        $this->assertFalse(Subscription::findOrFail($granting[3])->hasEnded());
    }

    public function test_institutional_subscription_covers_hosts_of_its_domain(): void
    {
        $institutional = InstitutionalSubscription::factory()->create(['domain' => 'Example.org']);
        InstitutionalSubscription::factory()->create(['domain' => '']);

        $this->assertSame([$institutional->id], InstitutionalSubscription::coveringHost('proxy.lib.EXAMPLE.org')->pluck('institutional_subscription_id')->all());
        $this->assertTrue(InstitutionalSubscription::coveringHost('example.org')->exists());
        $this->assertFalse(InstitutionalSubscription::coveringHost('badexample.org')->exists());
        $this->assertFalse(InstitutionalSubscription::coveringHost('example.org.evil.com')->exists());

        $subscription = $institutional->subscription;
        $this->assertTrue($subscription->institutionalSubscription->is($institutional));
        $this->assertTrue(Subscription::institutional()->whereKey($subscription->id)->exists());
        $this->assertFalse(Subscription::individual()->whereKey($subscription->id)->exists());
    }

    public function test_payment_data_is_kept_as_json(): void
    {
        $journal = Journal::factory()->create();
        $payer = User::factory()->create();
        $data = new PaymentData(PaymentType::PurchaseIssue, $journal->id, '19.9', 'CAD', $payer->id, 12, 'https://example.org/issue/view/12');
        $payment = OpenPayment::factory()->create(['payment_data' => $data]);

        $this->assertSame([
            'type' => 9,
            'contextId' => $journal->id,
            'amount' => '19.90',
            'currencyCode' => 'CAD',
            'userId' => $payer->id,
            'assocId' => 12,
            'requestUrl' => 'https://example.org/issue/view/12',
        ], json_decode(DB::table('queued_payments')->value('payment_data'), true));

        $found = $payment->fresh();
        $this->assertSame('19.90', $found->payment_data->amount);
        $this->assertSame(PaymentType::PurchaseIssue, $found->payment_data->type);
    }

    /** @return array<string, array{string, string}> stored text and expected amount */
    public static function serializedPayments(): array
    {
        return [
            'typed class' => ['O:25:"PKP\payment\QueuedPayment":8:{s:9:"paymentId";i:4;s:9:"contextId";i:1;s:6:"amount";d:25.5;s:12:"currencyCode";s:3:"USD";s:6:"userId";i:2;s:7:"assocId";i:5;s:4:"type";i:7;s:10:"requestUrl";s:19:"https://example.org";}', '25.50'],
            'oldest class' => ['O:13:"QueuedPayment":7:{s:9:"contextId";s:1:"1";s:6:"amount";s:3:"100";s:12:"currencyCode";s:3:"USD";s:6:"userId";s:1:"2";s:7:"assocId";s:1:"5";s:5:"_type";i:7;s:10:"requestUrl";s:19:"https://example.org";}', '100.00'],
        ];
    }

    #[DataProvider('serializedPayments')]
    public function test_payment_data_in_the_old_serialized_form_is_readable(string $stored, string $amount): void
    {
        $data = $this->storedPayment($stored)->payment_data;

        $this->assertEquals(new PaymentData(PaymentType::Publication, 1, $amount, 'USD', 2, 5, 'https://example.org'), $data);
    }

    #[DataProvider('unusablePayments')]
    public function test_unusable_payment_data_reads_as_null(?string $stored): void
    {
        $this->assertNull($this->storedPayment($stored)->payment_data);
    }

    /** @return array<string, array{?string}> */
    public static function unusablePayments(): array
    {
        return [
            'nothing' => [null],
            'broken' => ['O:13:"QueuedPayment":7:{s:9:"cont'],
            'no amount' => ['O:13:"QueuedPayment":3:{s:9:"contextId";i:1;s:6:"amount";N;s:4:"type";i:7;}'],
            'unknown type' => ['{"type":99,"contextId":1,"amount":"5.00"}'],
            'not an object' => ['i:5;'],
        ];
    }

    private function storedPayment(?string $data): OpenPayment
    {
        $id = DB::table('queued_payments')->insertGetId(
            ['date_created' => now(), 'date_modified' => now(), 'payment_data' => $data],
            'queued_payment_id',
        );

        return OpenPayment::findOrFail($id);
    }

    public function test_completed_payment_knows_what_was_paid_for(): void
    {
        $submission = Submission::factory()->create();
        $subscription = Subscription::factory()->create();
        $issue = Issue::factory()->create();
        $pay = fn (PaymentType $type, ?Model $item) => CompletedPayment::factory()->create(['payment_type' => $type, 'assoc_id' => $item?->id]);

        $expected = [
            [$pay(PaymentType::Publication, $submission), $submission],
            [$pay(PaymentType::RenewSubscription, $subscription), $subscription],
            [$pay(PaymentType::PurchaseIssue, $issue), $issue],
            [$pay(PaymentType::Donation, null), null],
        ];
        $loaded = CompletedPayment::with('item')->get()->keyBy('completed_payment_id');

        foreach ($expected as [$payment, $item]) {
            foreach ([$loaded[$payment->id]->item, $payment->fresh()->item] as $found) {
                $this->assertTrue($item === null ? $found === null : $item->is($found));
            }
        }

        $this->assertSame([$expected[0][0]->id], $submission->completedPayments->modelKeys());
        $this->assertSame([$expected[1][0]->id], $subscription->completedPayments->modelKeys());
        $this->assertTrue(CompletedPayment::factory()->waived()->create()->fresh()->isWaiver());
    }

    public function test_tombstone_is_found_by_journal_and_section(): void
    {
        $section = Section::factory()->create();
        $tombstone = Tombstone::factory()->create();
        $tombstone->setObjects()->make()->source()->associate($section->context)->save();
        $tombstone->setObjects()->make()->source()->associate($section)->save();
        Tombstone::factory()->create();

        $this->assertSame([$tombstone->id], Tombstone::inSet($section)->pluck('tombstone_id')->all());
        $this->assertSame([$tombstone->id], Tombstone::inSet($section->context)->pluck('tombstone_id')->all());
        $this->assertEqualsCanonicalizing([256, 530], DB::table('data_object_tombstone_oai_set_objects')->pluck('assoc_type')->all());
        $this->assertInstanceOf(Section::class, $tombstone->load('setObjects.source')->setObjects->last()->source);
    }

    public function test_resumption_token_expires(): void
    {
        $this->travelTo('2026-05-01 12:00:00');
        $token = OaiResumptionToken::factory()->create();
        $expired = OaiResumptionToken::factory()->expired()->create();

        $this->assertSame(now()->addDay()->getTimestamp(), (int) DB::table('oai_resumption_tokens')->where('token', $token->token)->value('expire'));
        $this->assertTrue($token->fresh()->expire->eq(now()->addDay()));
        $this->assertSame(['metadataPrefix' => 'oai_dc'], $token->fresh()->params);
        $this->assertSame([$token->id], OaiResumptionToken::valid()->pluck('oai_resumption_token_id')->all());

        (new OaiResumptionToken)->pruneAll();
        $this->assertNull($expired->fresh());
        $this->assertNotNull($token->fresh());
    }

    public function test_metrics_are_typed_and_limited_to_a_period(): void
    {
        $submission = Submission::factory()->create();
        SubmissionMetric::factory()->for($submission)->create(['date' => '2026-01-31']);
        $galley = SubmissionMetric::factory()->for($submission)->ofFile()->create(['date' => '2026-02-01']);
        SubmissionGeoMetric::factory()->for($submission)->create(['month' => 202601]);
        SubmissionGeoMetric::factory()->for($submission)->create(['month' => 202603]);

        $found = $submission->metrics()->during(now()->setDate(2026, 2, 1), now()->setDate(2026, 2, 28))->sole();
        $this->assertTrue($found->is($galley));
        $this->assertSame(UsageType::Galley, $found->assoc_type);
        $this->assertSame(UsageFileType::Pdf, $found->file_type);
        $this->assertSame('2026-02-01', $found->date->format('Y-m-d'));
        $this->assertSame(202601, SubmissionGeoMetric::during(now()->setDate(2026, 1, 15), now()->setDate(2026, 2, 10))->sole()->month);
    }

    public function test_fulltext_belongs_to_a_publication_of_the_submission(): void
    {
        $fulltext = SubmissionFulltext::factory()->create();

        $this->assertTrue($fulltext->submission->fulltexts->contains($fulltext));
        $this->assertTrue($fulltext->publication->fulltexts->contains($fulltext));
        $this->assertSame($fulltext->submission_id, $fulltext->publication->submission_id);
    }

    public function test_user_has_subscriptions_and_payments(): void
    {
        $user = User::factory()->create();
        $subscription = Subscription::factory()->for($user)->create();
        $payment = CompletedPayment::factory()->for($user)->create();

        $this->assertSame([$subscription->id], $user->subscriptions->modelKeys());
        $this->assertSame([$payment->id], $user->completedPayments->modelKeys());
        $this->assertSame([$payment->id], $payment->context->completedPayments->modelKeys());
    }
}

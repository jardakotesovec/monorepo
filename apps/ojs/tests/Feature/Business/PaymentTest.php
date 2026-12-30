<?php

namespace Tests\Feature\Business;

use App\Enums\IssueAccess;
use App\Enums\PaymentType;
use App\Enums\PublicationAccess;
use App\Enums\SubscriptionStatus;
use App\Mail\Subscriptions\IndividualSubscriptionPurchased;
use App\Mail\Subscriptions\PaymentRequested;
use App\Models\Issue;
use App\Models\Subscription;
use App\Payments\Access;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Mail;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Actions\Payments\FulfillPayment;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Mail\Payments\PaymentAnnounced;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Payments\PaymentData;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class PaymentTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Mail::fake();
        app(Extensions::class)->add(PaymentMethod::class, OnlineMethod::class);
        $this->journal = Journal::factory()->create([
            'publishing_mode' => PublishingMode::Subscription, 'payments_enabled' => true,
            'payment_plugin_name' => 'ManualPayment', 'manual_payment_instructions' => 'IBAN 123',
            'currency' => 'EUR', 'purchase_article_fee' => 12.5, 'purchase_issue_fee' => 40, 'publication_fee' => 300,
            'contact_email' => 'contact@example.org', 'contact_name' => 'Contact',
            'subscription_email' => 'subscriptions@example.org', 'subscription_name' => 'Sue',
        ]);
        $this->url = "/api/v2/journals/{$this->journal->path}";
    }

    public function test_a_reader_buys_an_article_and_the_manager_confirms_the_payment(): void
    {
        $publication = $this->publish();
        Sanctum::actingAs($reader = User::factory()->create());

        $id = $this->postJson("$this->url/me/openPayments", ['submissionId' => $publication->submission_id, 'returnUrl' => '/index.php/x/article/view/1'])
            ->assertCreated()
            ->assertJson(['data' => ['type' => 'purchaseArticle', 'amount' => '12.50', 'currency' => 'EUR', 'can' => ['pay' => true, 'announce' => true]]])
            ->json('data.id');
        $this->postJson("$this->url/me/openPayments", ['submissionId' => $publication->submission_id])->assertCreated()->assertJsonPath('data.id', $id);
        $this->postJson("$this->url/me/openPayments/$id/begin")->assertOk()->assertJsonPath('data', ['url' => null, 'instructions' => 'IBAN 123']);

        $this->postJson("$this->url/me/openPayments/$id/announce")->assertOk()->assertJsonPath('data.can.announce', false);
        $this->postJson("$this->url/me/openPayments/$id/announce")->assertOk();
        Mail::assertQueued(PaymentAnnounced::class, 1);

        Sanctum::actingAs($this->userWithRole(Role::SubscriptionManager, $this->journal));
        $this->getJson("$this->url/openPayments")->assertOk()->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.user.id', $reader->id)
            ->assertJsonPath('data.0.item.name', (string) $publication->title);
        $this->postJson("$this->url/openPayments/$id/confirm")->assertSuccessful()->assertJsonPath('data.amount', '12.50');
        $this->postJson("$this->url/openPayments/$id/confirm")->assertNotFound();

        $this->assertDatabaseCount('completed_payments', 1);
        $this->assertDatabaseCount('queued_payments', 0);
        Sanctum::actingAs($reader);
        app(Access::class)->forget();
        $this->postJson("$this->url/me/openPayments", ['submissionId' => $publication->submission_id])->assertConflict()->assertJsonPath('code', 'nothing_to_pay');
    }

    public function test_an_issue_can_be_bought(): void
    {
        $issue = $this->publish()->issue;
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("$this->url/me/openPayments", ['issueId' => $issue->id])->assertCreated()->assertJsonPath('data.amount', '40.00');
        $issue->forceFill(['access_status' => IssueAccess::Open])->save();
        app(Access::class)->forget();
        $this->postJson("$this->url/me/openPayments", ['issueId' => $issue->id])->assertConflict();
    }

    public function test_only_what_is_published_here_can_be_bought(): void
    {
        $publication = $this->publish();
        $publication->forceFill(['status' => PublicationStatus::Queued])->save();
        Sanctum::actingAs(User::factory()->create());

        $this->postJson("$this->url/me/openPayments", ['submissionId' => $publication->submission_id])->assertNotFound();
        $this->postJson("$this->url/me/openPayments", ['issueId' => Issue::factory()->published()->create()->id])->assertNotFound();
        $this->postJson("$this->url/me/openPayments", [])->assertUnprocessable();
        $this->postJson("$this->url/me/openPayments", ['issueId' => 1, 'returnUrl' => 'https://evil.example.org'])->assertUnprocessable()->assertJsonValidationErrors('returnUrl');
    }

    public function test_the_payments_of_others_do_not_exist(): void
    {
        $payment = $this->queue(User::factory()->create());

        Sanctum::actingAs(User::factory()->create());
        $this->getJson("$this->url/me/openPayments/$payment->id")->assertNotFound();
        $this->postJson("$this->url/me/openPayments/$payment->id/begin")->assertNotFound();
        $this->postJson("$this->url/me/openPayments/$payment->id/announce")->assertNotFound();

        Sanctum::actingAs($payment->user);
        $this->getJson("$this->url/me/openPayments/$payment->id")->assertOk();
        $this->getJson('/api/v2/journals/'.Journal::factory()->create()->path."/me/openPayments/$payment->id")->assertNotFound();
    }

    public function test_a_provider_that_calls_twice_is_answered_twice_and_paid_once(): void
    {
        $subscription = Subscription::factory()->for($this->journal)->create([
            'status' => SubscriptionStatus::AwaitingOnlinePayment, 'date_start' => today(), 'date_end' => today(),
        ]);
        $this->journal->forceFill(['enable_subscription_online_payment_notification_purchase_individual' => true])->save();
        EmailTemplate::factory()->create(['context_id' => $this->journal->id, 'email_key' => 'SUBSCRIPTION_PURCHASE_INDL', 'alternate_to' => null, 'body' => ['en' => 'Until {$expiryDate}.']]);
        $payment = $this->queue($subscription->user, PaymentType::PurchaseSubscription, $subscription->id);

        $first = app(FulfillPayment::class)->handle($payment->id, new OnlineMethod);
        $second = app(FulfillPayment::class)->handle($payment->id, new OnlineMethod);

        $this->assertTrue($first->is($second));
        $this->assertDatabaseCount('completed_payments', 1);
        $this->assertSame(SubscriptionStatus::Active, $subscription->refresh()->status);
        $this->assertSame(today()->addYear()->toDateString(), $subscription->date_end->toDateString());
        Mail::assertQueued(IndividualSubscriptionPurchased::class, 1);
        Mail::assertQueued(IndividualSubscriptionPurchased::class, fn ($mail) => $mail->hasTo('subscriptions@example.org')
            && str_contains($mail->render(), 'Until '.today()->addYear()->format('Y-m-d')));
    }

    public function test_the_journal_hears_of_subscriptions_if_nobody_else_is_named(): void
    {
        $this->journal->forceFill(['subscription_email' => null, 'enable_subscription_online_payment_notification_purchase_individual' => true])->save();
        $subscription = Subscription::factory()->for($this->journal)->create(['status' => SubscriptionStatus::AwaitingOnlinePayment]);

        app(FulfillPayment::class)->handle($this->queue($subscription->user, PaymentType::PurchaseSubscription, $subscription->id)->id, new OnlineMethod);

        Mail::assertQueued(IndividualSubscriptionPurchased::class, fn ($mail) => $mail->hasTo('contact@example.org'));
    }

    public function test_the_payer_tells_who_looks_after_it(): void
    {
        $subscription = Subscription::factory()->for($this->journal)->create(['status' => SubscriptionStatus::AwaitingManualPayment]);
        Sanctum::actingAs($payer = $subscription->user);
        $announce = fn (PaymentType $type, int $itemId) => $this->postJson("$this->url/me/openPayments/{$this->queue($payer, $type, $itemId)->id}/announce")->assertOk();

        $announce(PaymentType::PurchaseSubscription, $subscription->id);
        Mail::assertQueued(PaymentAnnounced::class, fn ($mail) => $mail->hasTo('subscriptions@example.org') && $mail->render() && $mail->hasFrom($payer->email));
        $announce(PaymentType::PurchaseArticle, $this->publish()->submission_id);
        Mail::assertQueued(PaymentAnnounced::class, fn ($mail) => $mail->hasTo('contact@example.org'));
    }

    public function test_payments_need_a_currency(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => true]));

        $this->patchJson("$this->url/settings/payments", ['currency' => null])->assertUnprocessable()->assertJsonValidationErrors('currency');
        $this->patchJson("$this->url/settings/payments", ['currency' => null, 'paymentsEnabled' => false])->assertOk();
        $this->patchJson("$this->url/settings/payments", ['paymentsEnabled' => true])->assertUnprocessable()->assertJsonValidationErrors('currency');
    }

    public function test_the_database_takes_one_payment_per_request(): void
    {
        $payment = CompletedPayment::factory()->create(['queued_payment_id' => 5]);

        $this->expectException(UniqueConstraintViolationException::class);
        CompletedPayment::factory()->create(['queued_payment_id' => $payment->queued_payment_id]);
    }

    public function test_an_online_payment_goes_to_the_provider(): void
    {
        $this->journal->forceFill(['payment_plugin_name' => 'online'])->save();
        $payment = $this->queue($user = User::factory()->create());
        Sanctum::actingAs($user);

        $this->postJson("$this->url/me/openPayments/$payment->id/begin")->assertOk()->assertJsonPath('data.url', "https://pay.example.org/$payment->id?amount=12.50");
        $this->postJson("$this->url/me/openPayments/$payment->id/announce")->assertConflict()->assertJsonPath('code', 'payment_is_online');
    }

    public function test_a_request_expires_and_is_deleted_later(): void
    {
        $payment = $this->queue($user = User::factory()->create());
        $payment->forceFill(['expiry_date' => today()])->save();
        Sanctum::actingAs($user);
        $this->postJson("$this->url/me/openPayments/$payment->id/begin")->assertOk();

        $this->travel(2)->days();
        $this->postJson("$this->url/me/openPayments/$payment->id/begin")->assertConflict()->assertJsonPath('code', 'payment_expired');
        $this->artisan('model:prune', ['--model' => OpenPayment::class]);
        $this->assertModelExists($payment);
        $this->travel(2)->months();
        $this->artisan('model:prune', ['--model' => OpenPayment::class]);
        $this->assertModelMissing($payment);
    }

    public function test_the_publication_fee_is_requested_and_recorded(): void
    {
        $submission = $this->publish()->submission;
        $this->assign($author = User::factory()->create(), $submission, Role::Author);
        $this->assign($second = User::factory()->create(), $submission, Role::Author);
        $url = "$this->url/submissions/$submission->id/publicationFee";
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal));

        $this->getJson($url)->assertOk()->assertJson(['data' => ['fee' => ['amount' => '300.00', 'currency' => 'EUR'], 'status' => 'unpaid', 'isDue' => true, 'requestedAt' => null]]);
        $this->postJson("$url/request")->assertOk();
        $this->postJson("$url/request")->assertOk()->assertJsonPath('data.requestedAt', fn ($date) => $date !== null);
        Mail::assertQueued(PaymentRequested::class, 4);
        $this->assertDatabaseCount('queued_payments', 1);
        $this->assertSame(2, UserNotification::query()->where('type', NotificationType::PaymentRequired)->count());

        // Any of the authors can pay.
        $payment = OpenPayment::sole();
        Sanctum::actingAs($second);
        $this->getJson("$this->url/me/openPayments/$payment->id")->assertOk();

        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal));
        $this->putJson($url, ['status' => 'waived'])->assertOk()->assertJson(['data' => ['status' => 'waived', 'isDue' => false]]);
        $this->assertDatabaseCount('queued_payments', 0);
        $this->assertSame(0, UserNotification::query()->where('type', NotificationType::PaymentRequired)->count());
        $this->assertSame([auth()->id(), true], [CompletedPayment::sole()->user_id, CompletedPayment::sole()->isWaiver()]);
        $this->putJson($url, ['status' => 'paid'])->assertOk()->assertJsonPath('data.status', 'paid');
        $payment = CompletedPayment::sole();
        $this->assertSame([$author->id, '300.00', 'ManualPayment'], [$payment->user_id, $payment->amount, $payment->payment_method_plugin_name]);
        $this->postJson("$url/request")->assertConflict()->assertJsonPath('code', 'no_fee_due');
        $this->putJson($url, ['status' => 'unpaid'])->assertOk()->assertJsonPath('data.isDue', true);
        $this->putJson($url, ['status' => 'free'])->assertUnprocessable();
    }

    public function test_an_article_is_not_published_before_its_fee_is_paid(): void
    {
        $submission = Submission::factory()->for($this->journal)->create();
        $url = "$this->url/submissions/$submission->id";
        $publication = "$url/publications/$submission->current_publication_id";
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal));
        $this->patchJson($publication, ['issueAssignment' => 'noIssue'])->assertOk();

        $this->getJson("$publication/publishing")->assertOk()->assertJsonPath('data.can.publish', false)
            ->assertJsonPath('data.problems.*.property', ['publicationFee']);
        $this->postJson("$publication/publish")->assertJsonValidationErrors(['publicationFee' => __('editor.article.payment.publicationFeeNotPaid')]);

        $this->putJson("$url/publicationFee", ['status' => 'waived'])->assertOk();
        $this->postJson("$publication/publish")->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_who_decides_about_the_publication_fee(): void
    {
        $submission = $this->publish()->submission;
        $url = "$this->url/submissions/$submission->id/publicationFee";
        $expect = function (User $user, int $status) use ($url) {
            Sanctum::actingAs($user);
            $this->getJson($url)->assertStatus($status);
            $this->putJson($url, ['status' => 'waived'])->assertStatus($status);
        };

        $this->assign($author = User::factory()->create(), $submission, Role::Author);
        $expect($author, 403);
        $this->assign($assistant = User::factory()->create(), $submission, Role::Assistant);
        $expect($assistant, 403);
        $this->assign($manager = $this->userWithRole(Role::Manager, $this->journal), $submission, Role::Author);
        $expect($manager, 403);
        $this->assign($editor = User::factory()->create(), $submission, Role::SectionEditor);
        $expect($editor, 200);
        $expect($this->userWithRole(Role::Manager, Journal::factory()->create()), 403);
    }

    public function test_the_list_of_payments(): void
    {
        $submission = $this->publish()->submission;
        $payment = CompletedPayment::factory()->create([
            'context_id' => $this->journal->id, 'payment_type' => PaymentType::Publication, 'assoc_id' => $submission->id, 'amount' => '300.00',
            'user_id' => User::factory()->create(['username' => 'ada', 'given_name' => ['en' => '=cmd']])->id,
        ]);
        CompletedPayment::factory()->create();
        Sanctum::actingAs($manager = $this->userWithRole(Role::SubscriptionManager, $this->journal));

        $this->getJson("$this->url/payments?search=ada&types[]=publication")->assertOk()->assertJsonCount(1, 'data')
            ->assertJson(['data' => [['id' => $payment->id, 'type' => 'publication', 'amount' => '300.00', 'item' => ['id' => $submission->id]]]]);
        $this->getJson("$this->url/payments?search=nobody")->assertJsonCount(0, 'data');
        $this->getJson("$this->url/payments/$payment->id")->assertOk();
        $csv = $this->get("$this->url/payments", ['Accept' => 'text/csv'])->assertOk()->streamedContent();
        $this->assertStringContainsString("'=cmd", $csv);

        // Who pays for an article has written it.
        $this->giveRole($manager, Role::Reviewer, $this->journal);
        ReviewAssignment::factory()->for(ReviewRound::factory()->create(['submission_id' => $submission->id]))
            ->create(['reviewer_id' => $manager->id, 'review_method' => ReviewMethod::DoubleAnonymous]);
        $this->getJson("$this->url/payments")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$this->url/payments/$payment->id")->assertNotFound();

        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));
        $this->getJson("$this->url/payments")->assertForbidden();
        $this->getJson("$this->url/openPayments")->assertForbidden();
    }

    public function test_whoever_has_a_stake_in_the_article_does_not_confirm_its_fee(): void
    {
        $submission = $this->publish()->submission;
        $payer = User::factory()->create(['family_name' => ['en' => 'Vexley']]);

        foreach ([Role::Author, Role::Reviewer] as $role) {
            $payment = $this->queue($payer, PaymentType::Publication, $submission->id);
            $manager = $this->userWithRole(Role::SubscriptionManager, $this->journal);
            $role === Role::Author ? $this->assign($manager, $submission, $role) : ReviewAssignment::factory()
                ->for(ReviewRound::factory()->create(['submission_id' => $submission->id]))
                ->create(['reviewer_id' => $manager->id, 'review_method' => ReviewMethod::DoubleAnonymous]);

            Sanctum::actingAs($manager->fresh());
            $response = $this->postJson("$this->url/openPayments/$payment->id/confirm")->assertNotFound();
            $this->assertStringNotContainsString('Vexley', $response->getContent());
            $this->deleteJson("$this->url/openPayments/$payment->id")->assertNotFound();
            $this->assertModelExists($payment);
        }

        Sanctum::actingAs($this->userWithRole(Role::SubscriptionManager, $this->journal));
        $this->postJson("$this->url/openPayments/$payment->id/confirm")->assertSuccessful();
    }

    private function queue(User $user, PaymentType $type = PaymentType::PurchaseArticle, int $itemId = 1): OpenPayment
    {
        return OpenPayment::create(['payment_data' => new PaymentData($type, $this->journal->id, '12.50', 'EUR', $user->id, $itemId)]);
    }

    private function publish(): Publication
    {
        $submission = Submission::factory()->for($this->journal)->create(['submission_progress' => '']);
        $publication = Publication::factory()->for($submission)->create();
        $publication->forceFill([
            'status' => PublicationStatus::Published, 'date_published' => today(), 'access_status' => PublicationAccess::AsIssue,
            'issue_id' => Issue::factory()->published()->for($this->journal)->create(['access_status' => IssueAccess::Subscription])->id,
        ])->save();
        $submission->forceFill(['current_publication_id' => $publication->id])->save();

        return $publication;
    }
}

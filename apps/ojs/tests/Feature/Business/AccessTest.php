<?php

namespace Tests\Feature\Business;

use App\Enums\AccessReason;
use App\Enums\IssueAccess;
use App\Enums\PaymentType;
use App\Enums\PublicationAccess;
use App\Enums\SubscriptionFormat;
use App\Enums\SubscriptionStatus;
use App\Models\InstitutionalSubscription;
use App\Models\Issue;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use App\Payments\Access;
use App\Payments\AccessDecision;
use App\Payments\HostNames;
use Illuminate\Support\Facades\Cache;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class AccessTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private Issue $issue;

    private Publication $publication;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create([
            'publishing_mode' => PublishingMode::Subscription,
            'payments_enabled' => true, 'payment_plugin_name' => 'ManualPayment', 'manual_payment_instructions' => 'IBAN',
            'currency' => 'EUR', 'purchase_article_fee' => 12.5,
        ]);
        $this->issue = Issue::factory()->published()->for($this->journal)->create(['access_status' => IssueAccess::Subscription]);
        $this->publication = $this->publish();
    }

    public function test_guests_are_told_what_an_article_costs(): void
    {
        $decision = $this->decide();

        $this->assertFalse($decision->granted);
        $this->assertSame(AccessReason::SubscriptionRequired, $decision->reason);
        $this->assertSame('12.50 EUR', (string) $decision->articlePrice);
        $this->assertNull($decision->issuePrice);
    }

    public function test_nothing_is_offered_while_payments_are_not_set_up(): void
    {
        $this->journal->forceFill(['manual_payment_instructions' => null])->save();

        $this->assertNull($this->decide()->articlePrice);
    }

    public function test_open_content(): void
    {
        $this->publication->forceFill(['access_status' => PublicationAccess::Open])->save();
        $this->assertReason(AccessReason::OpenAccess);

        $this->publication->forceFill(['access_status' => PublicationAccess::AsIssue])->save();
        $this->issue->forceFill(['open_access_date' => now()->addDay()])->save();
        $this->assertReason(AccessReason::SubscriptionRequired);

        $this->travel(2)->days();
        $this->assertReason(AccessReason::OpenAccess);
        $this->travelBack();

        $this->journal->forceFill(['publishing_mode' => PublishingMode::OpenAccess])->save();
        $this->assertReason(AccessReason::OpenAccess);

        $this->journal->forceFill(['publishing_mode' => PublishingMode::None])->save();
        $this->assertReason(AccessReason::JournalNotOnline);
    }

    public function test_what_is_not_published_is_for_the_journal_and_its_authors(): void
    {
        $this->publication->forceFill(['status' => PublicationStatus::Queued])->save();
        $author = User::factory()->create();
        $this->assign($author, $this->publication->submission, Role::Author);

        $this->assertReason(AccessReason::NotPublished);
        $this->assertReason(AccessReason::NotPublished, $this->userWithRole(Role::Reader, $this->journal));
        $this->assertReason(AccessReason::NotPublished, $this->userWithRole(Role::Manager, Journal::factory()->create()));
        $this->assertReason(AccessReason::Preview, $this->userWithRole(Role::Manager, $this->journal));
        $this->assertReason(AccessReason::Preview, $author);
    }

    public function test_an_editor_who_reviews_anonymously_sees_no_preview(): void
    {
        $this->publication->forceFill(['status' => PublicationStatus::Queued])->save();
        $editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        $this->assertReason(AccessReason::Preview, $editor);

        $this->giveRole($editor, Role::Reviewer, $this->journal);
        $round = ReviewRound::factory()->create(['submission_id' => $this->publication->submission_id]);
        ReviewAssignment::factory()->for($round)->create(['reviewer_id' => $editor->id, 'review_method' => ReviewMethod::DoubleAnonymous]);

        $this->assertReason(AccessReason::NotPublished, $editor);
    }

    public function test_an_individual_subscription(): void
    {
        $subscription = Subscription::factory()->for($this->journal)->create();
        $this->assertReason(AccessReason::Subscription, $subscription->user);
        $this->assertReason(AccessReason::SubscriptionRequired, User::factory()->create());

        $subscription->forceFill(['status' => SubscriptionStatus::NeedsApproval])->save();
        $this->assertReason(AccessReason::SubscriptionRequired, $subscription->user);
        $subscription->forceFill(['status' => SubscriptionStatus::Active])->save();

        $subscription->type->forceFill(['format' => SubscriptionFormat::Print])->save();
        $this->assertReason(AccessReason::SubscriptionRequired, $subscription->user);
        $subscription->type->forceFill(['format' => SubscriptionFormat::PrintAndOnline])->save();

        $subscription->forceFill(['date_end' => today()])->save();
        $this->assertReason(AccessReason::Subscription, $subscription->user);
        $subscription->forceFill(['date_end' => today()->subDay()])->save();
        $this->assertReason(AccessReason::SubscriptionRequired, $subscription->user);

        $subscription->type->forceFill(['duration' => null])->save();
        $this->assertReason(AccessReason::Subscription, $subscription->user);
    }

    public function test_a_subscription_of_another_journal_is_worth_nothing(): void
    {
        $this->assertReason(AccessReason::SubscriptionRequired, Subscription::factory()->create()->user);
    }

    public function test_content_from_the_time_of_a_subscription_stays_readable_if_the_journal_wants_that(): void
    {
        $subscription = Subscription::factory()->ended()->for($this->journal)->create();
        $this->publication->forceFill(['date_published' => today()->subMonths(3)])->save();
        $this->assertReason(AccessReason::SubscriptionRequired, $subscription->user);

        $this->journal->forceFill(['subscription_expiry_partial' => true])->save();
        $this->assertReason(AccessReason::Subscription, $subscription->user);

        $this->publication->forceFill(['date_published' => today()->subDays(3)])->save();
        $this->assertReason(AccessReason::SubscriptionRequired, $subscription->user);
    }

    public function test_the_network_of_an_institution(): void
    {
        $subscription = $this->institutionalSubscription(['domain' => '']);
        InstitutionIpRange::fromText('10.1.0.0/16')->institution()->associate($subscription->institution)->save();

        $this->assertReason(AccessReason::Institution, null, '10.1.2.3');
        $this->assertReason(AccessReason::SubscriptionRequired, null, '10.2.2.3');
        $this->assertReason(AccessReason::SubscriptionRequired, null, '2001:db8::1');
    }

    public function test_the_domain_of_an_institution(): void
    {
        $this->institutionalSubscription(['domain' => 'example.org']);
        Cache::put(HostNames::key('10.9.9.1'), 'pc1.library.example.org');
        Cache::put(HostNames::key('10.9.9.2'), 'notexample.org');

        $this->assertReason(AccessReason::Institution, null, '10.9.9.1');
        $this->assertReason(AccessReason::SubscriptionRequired, null, '10.9.9.2');
    }

    public function test_purchases(): void
    {
        $user = User::factory()->create();
        $this->pay($user, PaymentType::PurchaseArticle, $this->publication->submission_id + 1000);
        $this->pay($user, PaymentType::Publication, $this->publication->submission_id);
        $this->assertReason(AccessReason::SubscriptionRequired, $user);

        $this->pay($user, PaymentType::PurchaseArticle, $this->publication->submission_id);
        $this->assertReason(AccessReason::Purchase, $user);

        $user = User::factory()->create();
        $this->pay($user, PaymentType::PurchaseIssue, $this->issue->id);
        $this->assertReason(AccessReason::Purchase, $user);
        $this->assertSame(AccessReason::Purchase, app(Access::class)->reader($this->journal, $user, null)->toIssue($this->issue)->reason);
    }

    public function test_a_membership_from_earlier_lasts_until_it_ends(): void
    {
        $this->assertReason(AccessReason::Membership, User::factory()->create(['date_end_membership' => (string) now()->addDay()->getTimestamp()])->fresh());
        $this->assertReason(AccessReason::SubscriptionRequired, User::factory()->create(['date_end_membership' => (string) now()->subDay()->getTimestamp()])->fresh());
    }

    public function test_only_pdf_files_can_be_restricted(): void
    {
        $this->journal->forceFill(['restrict_only_pdf' => true])->save();
        $galley = Galley::factory()->for($this->publication)->create();

        $this->assertFalse(app(Access::class)->toGalley($galley->fresh(), null, null)->granted);

        $galley->submissionFile->file->forceFill(['mimetype' => 'text/html'])->save();
        app(Access::class)->forget();
        $this->assertSame(AccessReason::NotRestrictedFormat, app(Access::class)->toGalley($galley->fresh(), null, null)->reason);
    }

    public function test_a_journal_can_ask_everybody_to_sign_in(): void
    {
        $this->journal->forceFill(['restrict_work_access' => true, 'publishing_mode' => PublishingMode::OpenAccess])->save();
        $this->assertReason(AccessReason::SignInRequired);
        $this->assertFalse($this->decide()->needsSubscription);
        $this->journal->forceFill(['publishing_mode' => PublishingMode::Subscription])->save();
        $this->assertReason(AccessReason::SignInRequired);
        $this->assertTrue($this->decide()->needsSubscription);
        $this->journal->forceFill(['publishing_mode' => PublishingMode::OpenAccess])->save();
        $this->assertReason(AccessReason::OpenAccess, User::factory()->create());

        $subscription = $this->institutionalSubscription(['domain' => '']);
        InstitutionIpRange::fromText('10.1.0.0/16')->institution()->associate($subscription->institution)->save();
        $this->assertReason(AccessReason::OpenAccess, null, '10.1.2.3');
    }

    public function test_a_whole_issue_costs_no_more_queries_than_one_article(): void
    {
        $user = Subscription::factory()->for($this->journal)->create()->user;
        $this->journal->forceFill(['subscription_expiry_partial' => true])->save();
        $count = function () use ($user) {
            app(Access::class)->forget();
            app(AccessResolver::class)->forget();
            $publications = Publication::query()->with(['submission', 'issue'])->where('issue_id', $this->issue->id)->get();

            return count($this->queriesOf(function () use ($user, $publications) {
                $reader = app(Access::class)->reader($this->journal, $user, '10.0.0.1')->prepare($publications);
                $publications->each(fn (Publication $publication) => $reader->toArticle($publication));
            }));
        };
        $count();
        $one = $count();
        $this->publish();
        $this->publish();

        $this->assertSame($one, $count());
    }

    public function test_the_publication_fee(): void
    {
        $submission = $this->publication->submission;
        $this->assertFalse(app(Access::class)->isFeeDue($submission));

        $submission->context->forceFill(['publication_fee' => 300])->save();
        $this->assertTrue(app(Access::class)->isFeeDue($submission));

        CompletedPayment::factory()->waived()->create([
            'context_id' => $this->journal->id, 'payment_type' => PaymentType::Publication, 'assoc_id' => $submission->id,
        ]);
        $this->assertFalse(app(Access::class)->isFeeDue($submission));
    }

    private function publish(): Publication
    {
        $publication = Publication::factory()->for(Submission::factory()->for($this->journal)->state(['submission_progress' => '']))->create();
        $publication->forceFill(['status' => PublicationStatus::Published, 'issue_id' => $this->issue->id, 'date_published' => today(), 'access_status' => PublicationAccess::AsIssue])->save();

        return $publication;
    }

    /** @param array<string, mixed> $attributes */
    private function institutionalSubscription(array $attributes): InstitutionalSubscription
    {
        $type = SubscriptionType::factory()->institutional()->for($this->journal)->create();
        $subscription = Subscription::factory()->for($this->journal)->for($type, 'type')->create();

        return InstitutionalSubscription::factory()->create(['subscription_id' => $subscription->id, ...$attributes]);
    }

    private function pay(User $user, PaymentType $type, int $itemId): void
    {
        CompletedPayment::factory()->create([
            'context_id' => $this->journal->id, 'user_id' => $user->id, 'payment_type' => $type, 'assoc_id' => $itemId,
        ]);
    }

    private function decide(?User $user = null, ?string $ip = null): AccessDecision
    {
        app(Access::class)->forget();

        return app(Access::class)->reader($this->journal->fresh(), $user, $ip)->toArticle($this->publication->fresh(['submission', 'issue']));
    }

    private function assertReason(AccessReason $reason, ?User $user = null, ?string $ip = null): void
    {
        $this->assertSame($reason, $this->decide($user, $ip)->reason);
    }
}

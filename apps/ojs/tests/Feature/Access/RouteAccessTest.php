<?php

namespace Tests\Feature\Access;

use App\Actions\Issues\PublishIssue;
use App\Enums\PaymentType;
use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use App\Models\IssueGalley;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentData;
use Pkp\Core\Testing\ChecksRouteAccess;
use Tests\TestCase;

/** Who opens which address of the API. Those that are not of journals alone are listed in ChecksRouteAccess. */
final class RouteAccessTest extends TestCase
{
    use ChecksRouteAccess {
        people as private peopleOfAllApplications;
    }

    private const array SUBSCRIPTIONS = [
        '' => 'currencies possibleSubscribers',
        'fees' => 'show update',
        'institutions' => 'destroy index show store update',
        'openPayments' => 'confirm destroy index',
        'payments' => 'index show',
        'subscriptionPolicies' => 'show update',
        'subscriptionTypes' => 'destroy index order show store update',
        'subscriptions' => 'destroy index renew show store update',
    ];

    private static function ofThisApplication(): array
    {
        return [
            'everybody' => [
                '' => 'subscriptionOffer',
            ],
            'signedIn' => [
                // The issue here is published.
                'identifiers' => 'show',
                'issues' => 'index show',
                'issues.contents' => 'show',
                'me.openPayments' => 'store',
                'me.subscriptions' => 'index store',
            ],
            'editors' => [
                'statistics.issues' => 'index timeline',
            ],
            'subscriptions' => self::SUBSCRIPTIONS,
            'management' => [
                ...self::SUBSCRIPTIONS,
                'dois' => 'issues',
                'identifiers' => 'clearIssue',
                'issues' => 'destroy makeCurrent order publish store unpublish update',
                'issues.contents' => 'resetSections update',
                'issues.galleys' => 'content destroy index order show store update',
                'issues.order' => 'reset',
            ],
            'ofOnePerson' => [
                'me.openPayments' => 'announce begin show',
                'me.subscriptions' => 'pay',
            ],
            'missing' => [
                'issues.galleys' => 'content',
            ],
        ];
    }

    public static function people(): array
    {
        return [
            ...self::peopleOfAllApplications(),
            'subscription manager' => [Role::SubscriptionManager, ['signedIn', 'subscriptions', 'reports']],
        ];
    }

    private function closedWithTheContext(): array
    {
        return ['me.subscriptions.store', 'me.openPayments.store'];
    }

    private function settings(): array
    {
        return [
            'enabled_doi_types' => ['publication', 'issue'], 'payments_enabled' => true, 'currency' => 'EUR', 'payment_plugin_name' => 'ManualPayment',
            'publishing_mode' => PublishingMode::Subscription,
        ];
    }

    private function thingsOf(Journal $journal, Submission $submission, User $stranger): array
    {
        $this->enablePlugin('urn', $journal);
        $issue = Issue::factory()->create(['journal_id' => $journal->id]);
        app(PublishIssue::class)->handle($issue, $stranger, makeCurrent: true, notifyReaders: false);
        $submission->currentPublication->update(['issue_id' => $issue->id]);

        return [
            'completedPayment' => CompletedPayment::factory()->create(['context_id' => $journal->id])->getKey(),
            'doiItem' => $issue->id,
            'doiType' => 'issue',
            'galley' => IssueGalley::factory()->create(['issue_id' => $issue->id])->getKey(),
            'identifiedItem' => $issue->id,
            'identifiedKind' => KindsOfJournals::ISSUE,
            'issue' => $issue->id,
            'openPayment' => OpenPayment::factory()->create(['payment_data' => new PaymentData(
                type: PaymentType::PurchaseArticle, contextId: $journal->id, amount: '50.00', currency: 'EUR', userId: $stranger->id, itemId: $submission->id,
            )])->getKey(),
            'operation' => 'articles',
            'subscription' => Subscription::factory()->create(['journal_id' => $journal->id, 'user_id' => $stranger->id])->getKey(),
            'subscriptionType' => SubscriptionType::factory()->create(['journal_id' => $journal->id])->getKey(),
        ];
    }
}

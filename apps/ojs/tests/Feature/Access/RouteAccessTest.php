<?php

namespace Tests\Feature\Access;

use App\Actions\Issues\PublishIssue;
use App\Enums\PaymentType;
use App\Identifiers\KindsOfJournals;
use App\Models\Issue;
use App\Models\IssueGalley;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route as Routes;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Auth\PasswordConfirmation;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Payments\PaymentData;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\Blocks\CustomBlocks;
use Tests\RefreshDatabase;
use Tests\TestCase;

/**
 * Tries every address of the API that is not below a submission as people with
 * each role. A new route has to be added to one of the lists.
 *
 * What a person may see of an answer is for the tests of the areas. See
 * Workflow\AccessTest for submissions.
 */
final class RouteAccessTest extends TestCase
{
    use RefreshDatabase;

    private const array EVERYBODY = [
        '' => 'masthead publicComments search subscriptionOffer',
        'api' => 'search',
        'masthead' => 'history',
        'sushi' => 'members report reports status',
    ];

    /** Public information, and the own things of whoever asks. */
    private const array SIGNED_IN = [
        '' => 'contributorOptions countries dataCitationOptions index reviewingInterests show submissionFilters submissionOptions termSuggestions',
        'api' => 'passwordConfirmation',
        'api.site.me' => 'show',
        'api.site.me.impersonation' => 'stop',
        'api.site.me.notifications' => 'index unreadCount update updateMany',
        'comments' => 'report store',
        // The issue here is published. Who may change it is asked after the data, see IdentifierController.
        'identifiers' => 'complete index show update',
        'issues' => 'index show',
        'issues.contents' => 'show',
        'me' => 'password show',
        'me.email' => 'destroy store',
        'me.impersonation' => 'stop',
        'me.notificationPreferences' => 'show update',
        'me.notifications' => 'index unreadCount update updateMany',
        'me.openPayments' => 'store',
        'me.profile' => 'show update',
        'me.profile.image' => 'destroy store',
        'me.profile.orcid' => 'destroy',
        'me.roles' => 'destroy elsewhere index store',
        'me.submissionViews' => 'index',
        'me.submissions' => 'index',
        'me.subscriptions' => 'index store',
        'me.tokens' => 'index store',
        'me.tokens.legacy' => 'destroy',
        'publicImages' => 'store',
        'rorOrganizations' => 'index store',
        'sections' => 'index show',
        'submissions' => 'destroyDrafts store',
        'uploads' => 'store',
    ];

    /** Everybody who sends files. */
    private const array SENDERS = [
        'genres' => 'index show',
    ];

    private const array REVIEWERS = [
        'me.reviewAssignmentViews' => 'index',
        'me.reviewAssignments' => 'index',
    ];

    /** What the pages for submissions need. */
    private const array EDITORIAL = [
        'categories' => 'index show',
        'emailTemplates' => 'index show',
        'libraryFiles' => 'content index show',
        'reviewForms' => 'index show',
        'reviewForms.elements' => 'index show',
        'reviewerRecommendations' => 'index show',
        'submissionViews' => 'index',
        'submissions' => 'index',
        'userGroups' => 'index show',
    ];

    private const array EDITORS = [
        'statistics' => 'counter editorial context users',
        'statistics.issues' => 'index timeline',
        'statistics.context' => 'timeline',
        'statistics.publications' => 'cities countries files index regions timeline',
        'users' => 'editorialNotes index show',
    ];

    private const array REPORTS = [
        'statistics.reports' => 'index show',
    ];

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

    /** Also for managers who may not change the settings. */
    private const array MANAGEMENT = [
        'announcementTypes' => 'destroy index store update',
        'announcements' => 'destroy index show store update',
        'comments' => 'approve destroy hide index show',
        'comments.reports' => 'dismiss dismissAll index',
        'dois' => 'change depositAll export issues show submissions update',
        'identifiers' => 'assign clearIssue',
        'issues' => 'destroy makeCurrent order publish store unpublish update',
        'issues.contents' => 'resetSections update',
        'issues.galleys' => 'content destroy index order show store update',
        'issues.order' => 'reset',
        'toolRuns' => 'index store',
        'tools' => 'choices index show',
        'users' => 'impersonate',
    ];

    private const array SETTINGS = [
        '' => 'assignableEditors sidebarBlocks',
        'bulkEmails' => 'recipients store',
        'categories' => 'destroy store update',
        'contributorRoles' => 'destroy index store update',
        'customBlocks' => 'destroy index store update',
        'emailTemplates' => 'destroy reset store update',
        'emails' => 'index show',
        'genres' => 'destroy order restoreDefaults store update',
        'highlights' => 'destroy index order show store update',
        'identifiers' => 'clear',
        'invitations' => 'cancel index show store',
        'languages' => 'available destroy index store update',
        'libraryFiles' => 'destroy store update',
        'navigationMenuItems' => 'destroy index show store types update',
        'navigationMenus' => 'destroy index show store update',
        'plugins' => 'index update',
        'plugins.settings' => 'show update',
        'reviewForms' => 'destroy order store update',
        'reviewForms.copies' => 'store',
        'reviewForms.elements' => 'destroy order store update',
        'reviewerRecommendations' => 'destroy store update',
        'rights' => 'reset',
        'sections' => 'destroy order store update',
        'settings' => 'show update',
        'taskTemplates' => 'destroy index show store update variables',
        'theme' => 'update',
        'themes' => 'index',
        'userGroups' => 'destroy store update',
        'users' => 'disable enable merge message',
        'users.roles' => 'destroy destroyAll store update',
    ];

    /** Site administrators. With them all that begins with "api.site.". For that and for the journals themselves they confirm their password. */
    private const array SITE = [
        '' => 'destroy order store update',
        'languages' => 'restore',
        'users' => 'store update usernameSuggestion',
    ];

    /** Here they belong to somebody else, so they are for none of the people. */
    private const array OF_ONE_PERSON = [
        'api.site.me.notifications' => 'destroy',
        'invitations.answer' => 'accept decline show',
        'me.notifications' => 'destroy',
        'me.openPayments' => 'announce begin show',
        'me.reviewAssignments' => 'accept decline declineLetter draft show submit',
        'me.subscriptions' => 'pay',
        'me.tokens' => 'destroy',
        'toolRuns' => 'destroy file show',
        'uploads' => 'destroy',
    ];

    /** Not there in this test, so the answer to those who may is 404 too. And the report is not for everybody who sees some. */
    private const array MISSING = [
        'emailTemplates.destroy', 'issues.galleys.content', 'libraryFiles.content',
        'statistics.publications.cities', 'statistics.publications.countries', 'statistics.publications.regions',
        'statistics.reports.show',
    ];

    private Journal $journal;

    /** @var array<string, int|string|null> what is in the place of a parameter */
    private array $ids;

    /** @return array<string, array{?Role, list<array<string, string>>, 2?: array<string, mixed>}> */
    public static function people(): array
    {
        $management = [self::SIGNED_IN, self::SENDERS, self::EDITORIAL, self::EDITORS, self::REPORTS, self::SUBSCRIPTIONS, self::MANAGEMENT];

        return [
            'somebody without a role' => [null, [self::SIGNED_IN]],
            'author' => [Role::Author, [self::SIGNED_IN, self::SENDERS]],
            'reviewer' => [Role::Reviewer, [self::SIGNED_IN, self::SENDERS, self::REVIEWERS]],
            'assistant' => [Role::Assistant, [self::SIGNED_IN, self::SENDERS, self::EDITORIAL]],
            'section editor' => [Role::SectionEditor, [self::SIGNED_IN, self::SENDERS, self::EDITORIAL, self::EDITORS, self::REPORTS]],
            'subscription manager' => [Role::SubscriptionManager, [self::SIGNED_IN, self::SUBSCRIPTIONS, self::REPORTS]],
            'manager without settings' => [Role::Manager, $management, ['permit_settings' => false]],
            'manager' => [Role::Manager, [...$management, self::SETTINGS], ['permit_settings' => true]],
        ];
    }

    /**
     * @param  list<array<string, string>>  $lists
     * @param  array<string, mixed>  $group
     */
    #[DataProvider('people')]
    public function test_what_a_role_opens(?Role $role, array $lists, array $group = []): void
    {
        $user = $role === null ? User::factory()->create()->fresh() : $this->userWithRole($role, $this->journal, $group);

        $this->assertOpens(self::names(self::EVERYBODY, ...$lists), $user);
    }

    public function test_every_route_is_in_a_list(): void
    {
        $listed = self::names(
            self::EVERYBODY, self::SIGNED_IN, self::SENDERS, self::REVIEWERS, self::EDITORIAL, self::EDITORS, self::REPORTS,
            self::SUBSCRIPTIONS, self::MANAGEMENT, self::SETTINGS, self::SITE, self::OF_ONE_PERSON,
        );
        $routes = array_filter(array_keys($this->routes()), fn (string $name) => ! str($name)->is('api.site.*') || str($name)->is('api.site.me.*'));

        $this->assertSame([], array_values(array_diff($routes, $listed)), 'Who may use them?');
        $this->assertSame([], array_values(array_diff($listed, $routes)), 'There are no such routes.');
    }

    public function test_guests(): void
    {
        $this->assertOpens(self::names(self::EVERYBODY), null);
    }

    public function test_managers_of_another_journal(): void
    {
        $this->assertOpens(self::names(self::EVERYBODY, self::SIGNED_IN), $this->userWithRole(Role::Manager, Journal::factory()->create(), ['permit_settings' => true]));
    }

    public function test_managers_whose_role_has_ended(): void
    {
        $user = $this->userWithRole(Role::Manager, $this->journal, ['permit_settings' => true]);
        $user->memberships()->update(['date_start' => now()->subYear(), 'date_end' => now()->subDay()]);

        $this->assertOpens(self::names(self::EVERYBODY, self::SIGNED_IN), $user);
    }

    public function test_site_administrators(): void
    {
        $everything = [self::EVERYBODY, self::SIGNED_IN, self::SENDERS, self::EDITORIAL, self::EDITORS, self::REPORTS, self::SUBSCRIPTIONS, self::MANAGEMENT, self::SETTINGS];
        $admin = $this->userWithRole(Role::SiteAdmin, null);

        $this->assertOpens([...self::names(...$everything, ...[self::SITE]), 'api.site.*'], $admin);
        // Everything in the journals, but nothing of the site.
        $this->assertOpens(array_diff(self::names(...$everything, ...[array_diff_key(self::SITE, ['' => null])]), ['me.tokens.store']), $admin, hasConfirmedPassword: false);
    }

    /** People without a role in it keep what is about their account. */
    public function test_a_journal_that_is_not_enabled(): void
    {
        $this->journal->update(['enabled' => false]);
        $open = $this->reached($this->routes(), User::factory()->create()->fresh(), true);

        $ofAccount = ['me.*', 'uploads.store', 'publicImages.store', 'countries', 'submissions.destroyDrafts', 'index', 'api.*'];
        $this->assertSame([], array_values(array_filter($open, fn (string $name) => ! str($name)->is($ofAccount) || in_array($name, ['me.subscriptions.store', 'me.openPayments.store'], true))));
        $this->assertSame([], $this->reached(array_diff_key($this->routes(), ['api.search' => null]), null, false));
    }

    /** What gives lasting access to an account, and the administration of the site, needs its owner at the screen. */
    public function test_tokens(): void
    {
        $token = $this->userWithRole(Role::SiteAdmin, null)->createToken('script')->plainTextToken;
        $ownerOnly = ['me.email.*', 'me.password', 'me.profile.orcid.destroy', 'me.tokens.*', 'users.impersonate', 'api.site.*', ...self::names(['' => self::SITE['']])];
        $open = array_filter($this->reached($this->routes(), null, true, ['Authorization' => "Bearer $token"]), fn (string $name) => str($name)->is($ownerOnly) && ! str($name)->is('api.site.me.*'));

        $this->assertSame([], array_values($open));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSite();
        $this->withoutMiddleware(ThrottleRequests::class);
        Storage::fake('local');
        Storage::fake('public');
        Http::preventStrayRequests();
        Mail::fake();
        Bus::fake();
        app(EmailTexts::class)->install(['en']);

        $this->journal = app(CreateContext::class)->handle([
            'path' => 'physics', 'enabled' => true, 'name' => ['en' => 'Physics'], 'acronym' => ['en' => 'P'], 'contact_name' => 'Office', 'contact_email' => 'office@example.org',
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication', 'issue'], 'enable_public_comments' => true, 'enable_announcements' => true,
            'payments_enabled' => true, 'currency' => 'EUR', 'payment_plugin_name' => 'ManualPayment', 'publishing_mode' => PublishingMode::Subscription,
        ], null)->fresh();
        $this->createSite()->update(['enable_bulk_emails' => [$this->journal->id]]);
        $this->enablePlugin('native', $this->journal);
        $this->enablePlugin('urn', $this->journal);
        $this->ids = $this->things();
        app(AccessResolver::class)->forget();
    }

    /**
     * One of everything that an address can name.
     *
     * @return array<string, int|string|null>
     */
    private function things(): array
    {
        $journal = $this->journal;
        $inJournal = ['context_id' => $journal->id];
        $stranger = $this->userWithRole(Role::Reviewer, $journal);
        $issue = Issue::factory()->create(['journal_id' => $journal->id]);
        app(PublishIssue::class)->handle($issue, $stranger, makeCurrent: true, notifyReaders: false);
        $submission = Submission::factory()->create([...$inJournal, 'status' => SubmissionStatus::Published, 'stage_id' => WorkflowStage::Done]);
        $publication = $submission->refresh()->currentPublication;
        $publication->update(['status' => PublicationStatus::Published, 'date_published' => now()->subDay(), 'issue_id' => $issue->id]);
        $comment = UserComment::factory()->create(['publication_id' => $publication->id, 'is_approved' => true]);
        $form = ReviewForm::factory()->create(['assoc_type' => $journal->getMorphClass(), 'assoc_id' => $journal->id]);
        $round = ReviewRound::factory()->create(['submission_id' => $submission->id]);
        $block = app(CustomBlocks::class)->make(new Localized(['en' => 'Block']), new Localized(['en' => 'Text']), showTitle: true);
        app(CustomBlocks::class)->save($journal, $block);
        $ofJournal = ['assoc_type' => $journal->getMorphClass(), 'assoc_id' => $journal->id];

        return [
            'context' => $journal->path,
            'site' => 'site',
            'accessToken' => $stranger->createToken('script')->accessToken->getKey(),
            'announcement' => Announcement::factory()->create($ofJournal)->getKey(),
            'announcementType' => AnnouncementType::factory()->create($inJournal)->getKey(),
            'category' => Category::factory()->create($inJournal)->getKey(),
            'completedPayment' => CompletedPayment::factory()->create($inJournal)->getKey(),
            'contributorRole' => $journal->contributorRoles()->value('contributor_role_id'),
            'customBlock' => $block->key,
            'doiAction' => 'assign',
            'doiItem' => $issue->id,
            'doiType' => 'issue',
            'element' => ReviewFormElement::factory()->create(['review_form_id' => $form->id])->getKey(),
            'failedJob' => DB::table('failed_jobs')->insertGetId(['connection' => 'database', 'queue' => 'default', 'payload' => '{"data": {"commandName": "Gone"}}', 'exception' => 'Error']),
            'galley' => IssueGalley::factory()->create(['issue_id' => $issue->id])->getKey(),
            'genre' => $journal->genres()->value('genre_id'),
            'group' => 'masthead',
            'highlight' => Highlight::factory()->create($inJournal)->getKey(),
            'identifiedItem' => $issue->id,
            'identifiedKind' => KindsOfJournals::ISSUE,
            'identifier' => 'urn',
            'institution' => Institution::factory()->create($inJournal)->getKey(),
            'invitation' => Invitation::factory()->create([...$inJournal, 'inviter_id' => $stranger->id])->getKey(),
            'issue' => $issue->id,
            'key' => 'ANNOUNCEMENT',
            'libraryFile' => LibraryFile::factory()->create($inJournal)->getKey(),
            'locale' => 'en',
            'membership' => $stranger->memberships()->value('user_user_group_id'),
            'navigationMenu' => $journal->navigationMenus()->value('navigation_menu_id'),
            'navigationMenuItem' => $journal->navigationMenuItems()->value('navigation_menu_item_id'),
            'notification' => UserNotification::factory()->create(['assoc_id' => $submission->id, 'user_id' => $stranger->id])->getKey(),
            'openPayment' => OpenPayment::factory()->create(['payment_data' => new PaymentData(
                type: PaymentType::PurchaseArticle, contextId: $journal->id, amount: '50.00', currency: 'EUR', userId: $stranger->id, itemId: $submission->id,
            )])->getKey(),
            'operation' => 'articles',
            'ownReview' => ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'submission_id' => $submission->id, 'reviewer_id' => $stranger->id])->getKey(),
            'plugin' => 'urn',
            'report' => UserCommentReport::factory()->create(['user_comment_id' => $comment->id])->getKey(),
            'reportType' => 'tr',
            'reviewForm' => $form->id,
            'reviewerRecommendation' => $journal->reviewerRecommendations()->value('reviewer_recommendation_id'),
            'section' => $journal->sections()->value('section_id'),
            'statisticsReport' => 'counter',
            'subscription' => Subscription::factory()->create(['journal_id' => $journal->id, 'user_id' => $stranger->id])->getKey(),
            'subscriptionType' => SubscriptionType::factory()->create(['journal_id' => $journal->id])->getKey(),
            'taskTemplate' => EditorialTaskTemplate::factory()->create($inJournal)->getKey(),
            'tool' => 'native',
            'toolRun' => ToolRun::factory()->create(['context_id' => $journal->id, 'user_id' => $stranger->id])->getKey(),
            'upload' => TemporaryFile::factory()->create(['user_id' => $stranger->id])->getKey(),
            'user' => $stranger->id,
            'userComment' => $comment->id,
            'userGroup' => $journal->userGroups()->where('role_id', Role::Reader)->value('user_group_id'),
        ];
    }

    /** @param list<string> $names of routes, or patterns; all others have to refuse */
    private function assertOpens(array $names, ?User $user, bool $hasConfirmedPassword = true): void
    {
        $routes = $this->routes();
        $open = $this->reached($routes, $user, $hasConfirmedPassword);
        $isListed = fn (string $name) => str($name)->is($names);

        $this->assertSame([], array_values(array_filter($open, fn (string $name) => ! $isListed($name))), 'open to somebody who may not use it');
        // Things of the site are not made here.
        $expected = array_filter(array_keys($routes), fn (string $name) => $isListed($name) && ! str($name)->is([...self::MISSING, 'api.site.*']));
        $this->assertSame([], array_values(array_diff($expected, $open)), 'refused to somebody who may use it');
    }

    /**
     * An error in the data that is sent comes after the permission.
     *
     * @param  array<string, Route>  $routes
     * @param  array<string, string>  $headers
     * @return list<string> the names of the routes that did not refuse
     */
    private function reached(array $routes, ?User $user, bool $hasConfirmedPassword, array $headers = []): array
    {
        return array_keys(array_filter($routes, function (Route $route) use ($user, $hasConfirmedPassword, $headers) {
            $address = '/'.preg_replace_callback('/\{(\w+)\}/', fn (array $parameter) => $this->ids[$parameter[1]]
                ?? $this->fail("Nothing in things() for the parameter $parameter[1] of {$route->getName()}"), $route->uri());

            $this->app->forgetScopedInstances();
            $this->app['auth']->forgetGuards();
            $this->flushHeaders()->flushSession();
            $user === null || $this->actingAs($user->fresh(), 'web');
            $user === null || ! $hasConfirmedPassword || app(PasswordConfirmation::class)->renew();
            $level = DB::transactionLevel();
            DB::beginTransaction();

            try {
                $status = $this->json($route->methods()[0], $address, headers: $headers + ['Origin' => config('app.url')])->getStatusCode();
            } finally {
                DB::rollBack($level);
            }

            $this->assertLessThan(500, $status, $route->getName());

            return ! in_array($status, [401, 403, 404, 423], true);
        }));
    }

    /** @return array<string, Route> by name, without "api.journals." */
    private function routes(): array
    {
        return collect(Routes::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2/') && ! str_contains($route->uri(), '{submission}'))
            // Of plugins, which have tests of their own.
            ->reject(fn (Route $route) => str_starts_with((string) $route->getName(), 'api.plugins.'))
            ->keyBy(fn (Route $route) => str($route->getName())->chopStart('api.contexts.')->value())
            ->all();
    }

    /**
     * @param  array<string, string>  ...$lists
     * @return list<string>
     */
    private static function names(array ...$lists): array
    {
        return collect($lists)
            ->flatMap(fn (array $list) => collect($list)->flatMap(fn (string $actions, string $of) => array_map(
                fn (string $action) => ltrim("$of.$action", '.'),
                explode(' ', $actions),
            )))
            ->values()
            ->all();
    }
}

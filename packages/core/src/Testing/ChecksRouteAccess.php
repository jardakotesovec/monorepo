<?php

namespace Pkp\Core\Testing;

use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Auth\PasswordConfirmation;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\AnnouncementType;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\Highlight;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\ToolRun;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserComment;
use Pkp\Core\Models\UserCommentReport;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\Blocks\CustomBlocks;

/**
 * Tries every address of the API that is not below a submission as people with each role, and from another context. For
 * submissions see ChecksSubmissionAccess.
 *
 * A new route has to be added to one of the lists: that of the core to those here, that of an application to its own. What
 * a person may see of an answer is for the tests of the areas.
 */
trait ChecksRouteAccess
{
    use RefreshDatabase;

    /** Who opens what: the name of a group of routes, without "api.contexts.", and the actions in it. */
    private const array OF_ALL_APPLICATIONS = [
        'everybody' => [
            '' => 'masthead publicComments search',
            'api' => 'search',
            'masthead' => 'history',
            'sushi' => 'members report reports status',
        ],
        // Public information, and the own things of whoever asks.
        'signedIn' => [
            '' => 'contributorOptions countries dataCitationOptions index reviewingInterests show submissionFilters submissionOptions termSuggestions',
            'api' => 'passwordConfirmation',
            'api.site.me' => 'show',
            'api.site.me.impersonation' => 'stop',
            'api.site.me.notifications' => 'index unreadCount update updateMany',
            'comments' => 'report store',
            // Who may change the thing is asked after the data, see IdentifierController.
            'identifiers' => 'complete index update',
            'me' => 'password show',
            'me.email' => 'destroy store',
            'me.impersonation' => 'stop',
            'me.notificationPreferences' => 'show update',
            'me.notifications' => 'index unreadCount update updateMany',
            'me.profile' => 'show update',
            'me.profile.image' => 'destroy store',
            'me.profile.orcid' => 'destroy',
            'me.roles' => 'destroy elsewhere index store',
            'me.submissionViews' => 'index',
            'me.submissions' => 'index',
            'me.tokens' => 'index store',
            'me.tokens.legacy' => 'destroy',
            'publicImages' => 'store',
            'rorOrganizations' => 'index store',
            'sections' => 'index show',
            'submissions' => 'destroyDrafts store',
            'uploads' => 'store',
        ],
        // Everybody who sends files.
        'senders' => [
            'genres' => 'index show',
        ],
        'reviewers' => [
            'me.reviewAssignmentViews' => 'index',
            'me.reviewAssignments' => 'index',
        ],
        // What the pages for submissions need.
        'editorial' => [
            'categories' => 'index show',
            'emailTemplates' => 'index show',
            'libraryFiles' => 'content index show',
            'reviewForms' => 'index show',
            'reviewForms.elements' => 'index show',
            'reviewerRecommendations' => 'index show',
            'submissionViews' => 'index',
            'submissions' => 'index',
            'userGroups' => 'index show',
        ],
        'editors' => [
            'statistics' => 'counter editorial context users',
            'statistics.context' => 'timeline',
            'statistics.publications' => 'cities countries files index regions timeline',
            'users' => 'editorialNotes index show',
        ],
        'reports' => [
            'statistics.reports' => 'index show',
        ],
        // Also for managers who may not change the settings.
        'management' => [
            'announcementTypes' => 'destroy index store update',
            'announcements' => 'destroy index show store update',
            'comments' => 'approve destroy hide index show',
            'comments.reports' => 'dismiss dismissAll index',
            'dois' => 'change depositAll export show submissions update',
            'identifiers' => 'assign',
            'institutions' => 'destroy index show store update',
            'toolRuns' => 'index store',
            'tools' => 'choices index show',
            'users' => 'impersonate',
        ],
        'settings' => [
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
        ],
        // Site administrators, and all that begins with "api.site.". For the contexts themselves they confirm their password.
        'contexts' => [
            '' => 'destroy order store update',
        ],
        'site' => [
            'languages' => 'restore',
            'users' => 'store update usernameSuggestion',
        ],
        // Here they belong to somebody else, so they are for none of the people.
        'ofOnePerson' => [
            'api.site.me.notifications' => 'destroy',
            'invitations.answer' => 'accept decline show',
            'me.notifications' => 'destroy',
            'me.reviewAssignments' => 'accept decline declineLetter draft show submit',
            'me.tokens' => 'destroy',
            'toolRuns' => 'destroy file show',
            'uploads' => 'destroy',
        ],
        // Not there in this test, so the answer to those who may is 404 too. And the report is not for everybody who sees some.
        'missing' => [
            'emailTemplates' => 'destroy',
            'libraryFiles' => 'content',
            'statistics.publications' => 'cities countries regions',
            'statistics.reports' => 'show',
        ],
    ];

    private const array MANAGERS = ['signedIn', 'senders', 'editorial', 'editors', 'reports', 'management'];

    /** What is not the id of a thing in a context: the same words are known in every one of them. */
    private const array NOT_IDS = [
        'context', 'site', 'doiAction', 'doiType', 'failedJob', 'group', 'identifiedKind', 'identifier', 'key', 'locale', 'operation', 'plugin', 'reportType',
        'statisticsReport', 'tool',
    ];

    private Context $context;

    /** @var array<string, int|string|null> what is in the place of a parameter */
    private array $ids;

    /** @return array<string, array<string, string>> what only this application has, by the same names of people */
    abstract private static function ofThisApplication(): array;

    /** @return array<string, mixed> of the context, besides those that all have */
    abstract private function settings(): array;

    /**
     * What is in the place of the parameters that only this application has. With "doiType", "doiItem", "identifiedKind",
     * "identifiedItem" and "operation", one that the plugin native has.
     *
     * @param  Submission  $submission  its version is published
     * @param  User  $stranger  owns what belongs to a person
     * @return array<string, int|string|null>
     */
    abstract private function thingsOf(Context $context, Submission $submission, User $stranger): array;

    /** @return list<string> patterns for routes of the core that this application does not have */
    private function leftOut(): array
    {
        return [];
    }

    /** @return list<string> routes for everybody who is signed in, but only where they can read */
    private function closedWithTheContext(): array
    {
        return [];
    }

    /** @return list<string> routes that tell nothing about the context, and so are open where nobody can read */
    private function openWithoutTheContext(): array
    {
        return [];
    }

    /** @return array<string, array{?Role, list<string>, 2?: array<string, mixed>}> */
    public static function people(): array
    {
        return [
            'somebody without a role' => [null, ['signedIn']],
            'author' => [Role::Author, ['signedIn', 'senders']],
            'reviewer' => [Role::Reviewer, ['signedIn', 'senders', 'reviewers']],
            'assistant' => [Role::Assistant, ['signedIn', 'senders', 'editorial']],
            'section editor' => [Role::SectionEditor, ['signedIn', 'senders', 'editorial', 'editors', 'reports']],
            'manager without settings' => [Role::Manager, self::MANAGERS, ['permit_settings' => false]],
            'manager' => [Role::Manager, [...self::MANAGERS, 'settings'], ['permit_settings' => true]],
        ];
    }

    /**
     * @param  list<string>  $lists
     * @param  array<string, mixed>  $group
     */
    #[DataProvider('people')]
    public function test_what_a_role_opens(?Role $role, array $lists, array $group = []): void
    {
        $user = $role === null ? User::factory()->create()->fresh() : $this->userWithRole($role, $this->context, $group);

        $this->assertOpens(self::names('everybody', ...$lists), $user);
    }

    public function test_every_route_is_in_a_list(): void
    {
        $listed = self::names(...array_diff(array_unique(array_keys([...self::OF_ALL_APPLICATIONS, ...self::ofThisApplication()])), ['missing']));
        $routes = array_filter(array_keys($this->routes()), fn (string $name) => ! str($name)->is('api.site.*') || str($name)->is('api.site.me.*'));
        $leftOut = array_filter($listed, fn (string $name) => str($name)->is($this->leftOut()));

        $this->assertSame([], array_values(array_diff($routes, $listed)), 'Who may use them?');
        $this->assertSame([], array_values(array_diff($listed, $routes, $leftOut)), 'There are no such routes.');
        $this->assertSame([], array_values(array_intersect($routes, $leftOut)), 'They are here.');
    }

    public function test_guests(): void
    {
        $this->assertOpens(self::names('everybody'), null);
    }

    public function test_managers_of_another_context(): void
    {
        $this->assertOpens(self::names('everybody', 'signedIn'), $this->userWithRole(Role::Manager, Context::factory()->create(), ['permit_settings' => true]));
    }

    public function test_managers_whose_role_has_ended(): void
    {
        $user = $this->userWithRole(Role::Manager, $this->context, ['permit_settings' => true]);
        $user->memberships()->update(['date_start' => now()->subYear(), 'date_end' => now()->subDay()]);

        $this->assertOpens(self::names('everybody', 'signedIn'), $user);
    }

    public function test_site_administrators(): void
    {
        $everything = self::names('everybody', ...self::MANAGERS, ...['settings', 'site']);
        $admin = $this->userWithRole(Role::SiteAdmin, null);

        $this->assertOpens([...$everything, ...self::names('contexts'), 'api.site.*'], $admin);
        // Everything in the contexts, but nothing of the site.
        $this->assertOpens(array_diff($everything, ['me.tokens.store']), $admin, hasConfirmedPassword: false);
    }

    /** People without a role in it keep what is about their account. */
    public function test_a_context_that_is_not_enabled(): void
    {
        $this->context->update(['enabled' => false]);
        $open = $this->reached($this->routes(), User::factory()->create()->fresh(), true);

        $ofAccount = ['me.*', 'uploads.store', 'publicImages.store', 'countries', 'submissions.destroyDrafts', 'index', 'api.*', ...$this->openWithoutTheContext()];
        $this->assertSame([], array_values(array_filter($open, fn (string $name) => ! str($name)->is($ofAccount) || in_array($name, $this->closedWithTheContext(), true))));
        $this->assertSame([], $this->reached(array_diff_key($this->routes(), ['api.search' => null]), null, false));
    }

    /** What gives lasting access to an account, and the administration of the site, needs its owner at the screen. */
    public function test_tokens(): void
    {
        $token = $this->userWithRole(Role::SiteAdmin, null)->createToken('script')->plainTextToken;
        $ownerOnly = ['me.email.*', 'me.password', 'me.profile.orcid.destroy', 'me.tokens.*', 'users.impersonate', 'api.site.*', ...self::names('contexts')];
        $open = array_filter($this->reached($this->routes(), null, true, ['Authorization' => "Bearer $token"]), fn (string $name) => str($name)->is($ownerOnly) && ! str($name)->is('api.site.me.*'));

        $this->assertSame([], array_values($open));
    }

    /** Whoever manages two contexts finds in each only what is in it, and administrators find nothing of a context in the site. */
    public function test_things_of_another_context(): void
    {
        $other = Context::factory()->create();
        $manager = $this->userWithRole(Role::Manager, $this->context, ['permit_settings' => true]);
        $this->giveRole($manager, Role::Manager, $other, ['permit_settings' => true]);
        $routes = array_filter($this->routes(), fn (Route $route) => array_diff($route->parameterNames(), self::NOT_IDS) !== []);
        $this->ids['context'] = $other->path;
        // These look for the thing only when what is sent is right.
        $data = ['dois.update' => ['doi' => null], 'identifiers.update' => ['value' => null], 'me.notifications.update' => ['isRead' => true], 'api.site.me.notifications.update' => ['isRead' => true]];

        $this->assertSame([], $this->reached(array_filter($routes, fn (string $name) => ! str($name)->is('api.site.*'), ARRAY_FILTER_USE_KEY), $manager, true, data: $data));
        $this->assertSame([], $this->reached($routes, $this->userWithRole(Role::SiteAdmin, null), true, data: $data));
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

        $this->context = app(CreateContext::class)->handle([
            'path' => 'physics', 'enabled' => true, 'name' => ['en' => 'Physics'], 'acronym' => ['en' => 'P'], 'contact_name' => 'Office', 'contact_email' => 'office@example.org',
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'enable_public_comments' => true, 'enable_announcements' => true, ...$this->settings(),
        ], null)->fresh();
        $this->createSite()->update(['enable_bulk_emails' => [$this->context->id]]);
        $this->enablePlugin('native', $this->context);
        $this->enablePlugin('google-analytics', $this->context);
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
        $context = $this->context;
        $inContext = ['context_id' => $context->id];
        $ofContext = ['assoc_type' => $context->getMorphClass(), 'assoc_id' => $context->id];
        $stranger = $this->userWithRole(Role::Reviewer, $context);
        $submission = Submission::factory()->create([...$inContext, 'status' => SubmissionStatus::Published, 'stage_id' => WorkflowStage::Done])->refresh();
        $publication = $submission->currentPublication;
        $publication->update(['status' => PublicationStatus::Published, 'date_published' => now()->subDay()]);
        $comment = UserComment::factory()->create(['publication_id' => $publication->id, 'is_approved' => true]);
        $block = app(CustomBlocks::class)->make(new Localized(['en' => 'Block']), new Localized(['en' => 'Text']), showTitle: true);
        app(CustomBlocks::class)->save($context, $block);

        return [
            'context' => $context->path,
            'site' => 'site',
            'accessToken' => $stranger->createToken('script')->accessToken->getKey(),
            'announcement' => Announcement::factory()->create($ofContext)->getKey(),
            'announcementType' => AnnouncementType::factory()->create($inContext)->getKey(),
            'category' => Category::factory()->create($inContext)->getKey(),
            'contributorRole' => $context->contributorRoles()->value('contributor_role_id'),
            'customBlock' => $block->key,
            'doiAction' => 'assign',
            'failedJob' => DB::table('failed_jobs')->insertGetId(['connection' => 'database', 'queue' => 'default', 'payload' => '{"data": {"commandName": "Gone"}}', 'exception' => 'Error']),
            'genre' => $context->genres()->value('genre_id'),
            'group' => 'masthead',
            'highlight' => Highlight::factory()->create($inContext)->getKey(),
            'identifier' => 'urn',
            'institution' => Institution::factory()->create($inContext)->getKey(),
            'invitation' => Invitation::factory()->create([...$inContext, 'inviter_id' => $stranger->id])->getKey(),
            'key' => 'ANNOUNCEMENT',
            'libraryFile' => LibraryFile::factory()->create($inContext)->getKey(),
            'locale' => 'en',
            'membership' => $stranger->memberships()->value('user_user_group_id'),
            'navigationMenu' => $context->navigationMenus()->value('navigation_menu_id'),
            'navigationMenuItem' => $context->navigationMenuItems()->value('navigation_menu_item_id'),
            'notification' => UserNotification::factory()->create(['assoc_id' => $submission->id, 'user_id' => $stranger->id])->getKey(),
            'plugin' => 'google-analytics',
            'report' => UserCommentReport::factory()->create(['user_comment_id' => $comment->id])->getKey(),
            'reportType' => 'pr',
            'section' => $context->sections()->value(Section::keyName()),
            'statisticsReport' => 'counter',
            'taskTemplate' => EditorialTaskTemplate::factory()->create($inContext)->getKey(),
            'tool' => 'native',
            'toolRun' => ToolRun::factory()->create([...$inContext, 'user_id' => $stranger->id])->getKey(),
            'upload' => TemporaryFile::factory()->create(['user_id' => $stranger->id])->getKey(),
            'user' => $stranger->id,
            'userComment' => $comment->id,
            'userGroup' => $context->userGroups()->where('role_id', Role::Reader)->value('user_group_id'),
            ...(WorkflowStage::reviews() === [] ? [] : $this->thingsOfReviews($context, $submission, $stranger)),
            ...$this->thingsOf($context, $submission, $stranger),
        ];
    }

    /** @return array<string, int> */
    private function thingsOfReviews(Context $context, Submission $submission, User $reviewer): array
    {
        $form = ReviewForm::factory()->create(['assoc_type' => $context->getMorphClass(), 'assoc_id' => $context->id]);
        $round = ReviewRound::factory()->create(['submission_id' => $submission->id]);

        return [
            'element' => ReviewFormElement::factory()->create(['review_form_id' => $form->id])->getKey(),
            'ownReview' => ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'submission_id' => $submission->id, 'reviewer_id' => $reviewer->id])->getKey(),
            'reviewForm' => $form->id,
            'reviewerRecommendation' => $context->reviewerRecommendations()->value('reviewer_recommendation_id'),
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
        $expected = array_filter(array_keys($routes), fn (string $name) => $isListed($name) && ! str($name)->is([...self::names('missing'), 'api.site.*']));
        $this->assertSame([], array_values(array_diff($expected, $open)), 'refused to somebody who may use it');
    }

    /**
     * An error in the data that is sent comes after the permission.
     *
     * @param  array<string, Route>  $routes
     * @param  array<string, string>  $headers
     * @param  array<string, array<string, mixed>>  $data  by the names of routes
     * @return list<string> the names of the routes that did not refuse
     */
    private function reached(array $routes, ?User $user, bool $hasConfirmedPassword, array $headers = [], array $data = []): array
    {
        return array_keys(array_filter($routes, function (Route $route, string $name) use ($user, $hasConfirmedPassword, $headers, $data) {
            $address = '/'.preg_replace_callback('/\{(\w+)\}/', fn (array $parameter) => (string) ($this->ids[$parameter[1]]
                ?? $this->fail("Nothing in things() for the parameter $parameter[1] of $name")), $route->uri());

            $this->app->forgetScopedInstances();
            $this->app['auth']->forgetGuards();
            $this->flushHeaders()->flushSession();
            $user === null || $this->actingAs($user->fresh(), 'web');
            $user === null || ! $hasConfirmedPassword || app(PasswordConfirmation::class)->renew();
            $level = DB::transactionLevel();
            DB::beginTransaction();

            try {
                $status = $this->json($route->methods()[0], $address, $data[$name] ?? [], $headers + ['Origin' => config('app.url')])->getStatusCode();
            } finally {
                DB::rollBack($level);
            }

            $this->assertLessThan(500, $status, $name);

            return ! in_array($status, [401, 403, 404, 423], true);
        }, ARRAY_FILTER_USE_BOTH));
    }

    /** @return array<string, Route> by name, without "api.contexts." */
    private function routes(): array
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2/') && ! str_contains($route->uri(), '{submission}'))
            // Of plugins, which have tests of their own.
            ->reject(fn (Route $route) => str_starts_with((string) $route->getName(), 'api.plugins.'))
            ->keyBy(fn (Route $route) => str($route->getName())->chopStart('api.contexts.')->value())
            ->all();
    }

    /** @return list<string> names of the routes in these lists, those of the core and those of the application */
    private static function names(string ...$lists): array
    {
        $names = [];

        foreach ($lists as $list) {
            foreach ([self::OF_ALL_APPLICATIONS[$list] ?? [], self::ofThisApplication()[$list] ?? []] as $groups) {
                foreach ($groups as $group => $actions) {
                    array_push($names, ...array_map(fn (string $action) => ltrim("$group.$action", '.'), explode(' ', $actions)));
                }
            }
        }

        return $names;
    }
}

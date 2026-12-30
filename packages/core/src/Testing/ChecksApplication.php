<?php

namespace Pkp\Core\Testing;

use ArrayObject;
use Closure;
use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Contracts\Container\BindingResolutionException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Reflector;
use Illuminate\Support\Str;
use InvalidArgumentException;
use PhpToken;
use Pkp\Core\Actions\Accounts\MergeUsers;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Context\SettingsGroup;
use Pkp\Core\Context\SettingsGroups;
use Pkp\Core\Decisions\DecisionRules;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\SettingRow;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\NotificationTypes;
use Pkp\Core\Package;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Website\Slots;
use ReflectionClass;
use ReflectionParameter;
use Symfony\Component\Finder\Finder;

/**
 * What must be true in every application that is built on the core: what it says about itself fits together, and one work
 * goes the whole way. Each application has a test with this trait, which is the first one to run after a change of the core.
 */
trait ChecksApplication
{
    use RefreshDatabase;

    /**
     * What an editor chooses before a version goes online, by the names of the API. For the PATCH of the version.
     *
     * @return array<string, mixed>
     */
    protected function chosenBeforePublishing(): array
    {
        return [];
    }

    /** Adds to a work what only this application has, to see that it is deleted with the work. */
    protected function fillWork(Submission $submission): void {}

    /**
     * Settings of the core that this application has no use for. They are in no group.
     *
     * @return list<string>
     */
    protected function settingsNotOffered(): array
    {
        return [];
    }

    public function test_every_model_of_the_core_has_its_table_and_columns(): void
    {
        $missing = [];

        foreach (Finder::create()->files()->name('*.php')->depth(0)->in(Package::path('src/Models')) as $file) {
            $class = new ReflectionClass('Pkp\\Core\\Models\\'.$file->getBasename('.php'));

            // A pivot has no key of its own, and a row of settings no table of its own.
            if ($class->isAbstract() || $class->isSubclassOf(Pivot::class) || $class->name === SettingRow::class) {
                continue;
            }

            /** @var Model $model */
            $model = $class->newInstance();
            preg_match_all('/@property (?!-read)\S+ \$(\w+)/', (string) $class->getDocComment(), $documented);
            $columns = [...$documented[1], ...(array) $model->getKeyName(), ...array_keys(array_diff_key($model->getCasts(), $this->fieldsOf($model)))];

            foreach (Schema::hasTable($model->getTable()) ? array_diff(array_filter($columns), Schema::getColumnListing($model->getTable())) : ['(the table)'] as $column) {
                $missing[] = "{$model->getTable()}.$column";
            }
        }

        // Whoever takes payments says for what, see PaymentKind.
        if (! isset(ApplicationDefinition::current()->casts()[OpenPayment::class])) {
            $missing = array_values(array_diff($missing, ['queued_payments.(the table)', 'completed_payments.(the table)']));
        }

        // Only reviews ask for it.
        if (WorkflowStage::reviews() === []) {
            $missing = array_values(array_diff($missing, [new Section()->getTable().'.review_form_id']));
        }

        $section = ApplicationDefinition::current()->section();
        $this->assertTrue(Schema::hasColumn(new Section()->getTable(), $section->contextKey), "$section->table.$section->contextKey");
        $this->assertTrue(Schema::hasColumn('publications', $section->key), "publications.$section->key");
        $this->assertSame([], $missing);
    }

    /** Whoever wants to know what an application is reads it from top to bottom. An answer that needs code is a class of its own. */
    public function test_the_definition_only_lists(): void
    {
        $file = (string) new ReflectionClass(ApplicationDefinition::current())->getFileName();
        $conditions = array_filter(PhpToken::tokenize((string) file_get_contents($file)), fn (PhpToken $token) => $token->is([T_IF, T_MATCH, T_SWITCH, T_COALESCE, '?']));

        $this->assertSame([], array_values(array_map(fn (PhpToken $token) => basename($file).":$token->line $token->text", $conditions)));
        $this->assertDoesNotMatchRegularExpression('/(::query|\b(DB::\w+|config|app|auth|request))\(/', (string) file_get_contents($file));
    }

    public function test_the_decisions_fit_the_stages(): void
    {
        $application = ApplicationDefinition::current();
        $possible = [...$application->stages(), WorkflowStage::Done];

        foreach ($application->decisions()->rules as $rule) {
            /** @var DecisionRules $rule */
            $this->assertNotSame([], array_uintersect($rule->stages(), $possible, $this->byIdentity(...)), $rule::class.' is for a stage that this application does not have.');
        }

        $this->assertSame($application->stages(), array_values(array_unique($application->stages(), SORT_REGULAR)));
        $this->assertContains(WorkflowStage::Production, $application->stages(), 'Versions are published from there.');
    }

    /** From the API of the editors to the page for readers, and off again. */
    public function test_a_work_goes_online_and_is_read(): void
    {
        [$context, $submission, $manager] = $this->firstWork();
        $version = $this->apiOf($context, "submissions/$submission->id/publications/$submission->current_publication_id");
        $page = "/$context->path/".ApplicationDefinition::current()->workPath()."/$submission->id";
        $stage = Str::camel(VersionStage::final()->name);

        $this->get($page)->assertNotFound();

        $this->actingAs($manager, 'web');
        $this->patchJson($version, ['title' => ['en' => 'On the growth of moss'], ...$this->chosenBeforePublishing()])->assertOk();
        $this->putJson("$version/version", ['versionStage' => $stage, 'isMinor' => false])->assertOk();
        $this->getJson("$version/publishing")->assertOk()->assertJsonPath('data.can.publish', true)->assertJsonPath('data.outcome', 'published');

        // Whoever hears of it can still refuse it, and then nothing has happened.
        $refusals = new ArrayObject([new StateConflict('refused', 'Not today.')]);
        Event::listen(PublicationPublished::class, function () use ($refusals) {
            foreach ($refusals as $refusal) {
                throw $refusal;
            }
        });
        $this->postJson("$version/publish")->assertConflict()->assertJsonPath('code', 'refused');
        $this->getJson($version)->assertJsonPath('data.status', 'queued');
        $refusals->exchangeArray([]);

        $this->postJson("$version/publish")->assertOk()->assertJsonPath('data.status', 'published');

        $this->asGuest();
        $this->get($page)->assertOk()->assertSee('On the growth of moss')
            // The theme is the same for all, and says whose page it is.
            ->assertSee('<meta name="generator" content="'.ApplicationDefinition::current()->name().' ', false);

        $this->actingAs($manager, 'web');
        $this->postJson("$version/unpublish")->assertOk();
        $next = $this->postJson("$version/versions", ['versionStage' => $stage, 'isMinor' => false])->assertCreated()->json('data.id');
        $this->deleteJson($this->apiOf($context, "submissions/$submission->id/publications/$next"))->assertNoContent();

        $this->asGuest();
        $this->get($page)->assertNotFound();
        $this->assertSame(1, Publication::query()->where('submission_id', $submission->id)->count());
    }

    /** No address of the API may forget to say who can use it. */
    public function test_every_address_of_the_api_says_who_may_use_it(): void
    {
        $allows = fn (mixed $middleware) => is_string($middleware)
            && (in_array($middleware, ['public', 'own'], true) || Str::startsWith($middleware, ['can:', Authorize::class]));

        $this->assertSame([], $this->addressesOfApi(fn (Route $route) => ! array_any($route->gatherMiddleware(), $allows)));
    }

    public function test_every_address_of_the_api_asks_who_is_there_unless_it_is_public(): void
    {
        $this->assertSame([], $this->addressesOfApi(
            fn (Route $route) => array_intersect(['public', 'auth:sanctum,legacy-token'], $route->gatherMiddleware()) === [],
        ));
    }

    /**
     * An application that takes the routes of a topic of the core also answers the question of this topic, which it binds in
     * its TopicServiceProvider. Here is everything that a controller asks for, and what that asks for in turn.
     */
    public function test_the_questions_of_all_topics_are_answered(): void
    {
        $failed = [];

        foreach (Router::getRoutes()->getRoutes() as $route) {
            /** @var Route $route */
            if ($route->getControllerClass() === null) {
                continue;
            }

            $arguments = collect($route->signatureParameters())
                ->reject(fn (ReflectionParameter $argument) => in_array($argument->name, $route->parameterNames(), true))
                ->map(fn (ReflectionParameter $argument) => Reflector::getParameterClassName($argument))
                // A request validates itself as soon as it is made.
                ->filter(fn (?string $class) => Str::startsWith((string) $class, [app()->getNamespace(), 'Pkp\\Core\\']) && ! is_subclass_of($class, Request::class));

            foreach ([$route->getControllerClass(), ...$arguments] as $class) {
                try {
                    app($class);
                } catch (BindingResolutionException $exception) {
                    $failed[] = $exception->getMessage();
                }
            }
        }

        $this->assertSame([], array_values(array_unique($failed)));
    }

    public function test_every_setting_is_in_one_group_or_has_a_place_of_its_own(): void
    {
        $grouped = array_merge(...array_values(app(SettingsGroups::class)->fields()));
        $elsewhere = [
            'is_being_deleted', 'theme_plugin_path',
            'supported_locales', 'supported_form_locales', 'supported_submission_locales', 'supported_submission_metadata_locales',
            'supported_added_submission_locales', 'supported_default_submission_locale',
            ...$this->settingsNotOffered(),
        ];
        $names = array_column([...Context::fields(), ...ApplicationDefinition::current()->fields()[Context::class]], 'name');

        $this->assertSame([], array_values(array_diff($names, $grouped, $elsewhere)), 'Add new settings to a group.');
        $this->assertSame([], array_values(array_diff([...$grouped, ...$elsewhere], $names)), 'There are no such settings.');
        $this->assertSame([], array_values(array_diff_key($grouped, array_unique($grouped))), 'These are in two groups.');
        $this->assertSame([], array_values(array_intersect($grouped, $elsewhere)));
    }

    /** As a form does: all fields of the group, as they are. */
    public function test_every_group_of_settings_is_read_and_saved(): void
    {
        [$context, , $manager] = $this->firstWork();
        $context->update(['supported_form_locales' => $context->supported_locales]);
        $this->actingAs($manager, 'web');

        foreach (SettingsGroup::all() as $name => $group) {
            $address = $this->apiOf($context, "settings/$name");
            $before = $this->getJson($address)->assertOk()->json('data');
            $names = array_map(
                fn (Field $field) => $field->jsonName(),
                array_filter(Context::fieldDefinitions(), fn (Field $field) => $group->has($field) && ! $field->hidden),
            );
            // Files are uploaded first, and some switches are not for everybody.
            $sent = array_diff_key(array_intersect_key($before, array_flip($names)), array_flip([
                'pageHeaderLogoImage', 'homepageImage', 'favicon', 'contextThumbnail', 'styleSheet', 'envelopeSender', 'disableBulkEmailUserGroups',
            ]));

            $this->assertSame([], array_values(array_diff($names, array_keys($before))), $name);
            $saved = $this->patchJson($address, $sent);
            $this->assertSame([], $saved->json('errors') ?? [], $name);
            $this->assertSame($before, $saved->assertOk()->json('data'), $name);
        }

        $this->getJson($this->apiOf($context, 'settings/unknown'))->assertNotFound();
    }

    /** What is wrong in a request is a message, no matter what it is. */
    public function test_odd_values_are_refused_with_a_message(): void
    {
        [$context, , $manager] = $this->firstWork();
        $this->actingAs($manager, 'web');
        $failed = [];
        $try = function (string $method, string $path, array $names) use ($context, &$failed) {
            foreach (['a word', [], [[1]], ['en' => []]] as $value) {
                $response = $this->json($method, $this->apiOf($context, $path), array_fill_keys($names, $value));

                if ($response->status() >= 500) {
                    $failed[] = "$path ".json_encode($value).': '.Str::limit($response->exception?->getMessage() ?? '', 200);
                }
            }
        };

        foreach (array_keys(SettingsGroup::all()) as $name) {
            $try('PATCH', "settings/$name", array_keys($this->getJson($this->apiOf($context, "settings/$name"))->json('data')));
        }

        $try('POST', 'sections', ['title', 'path', 'reviewFormId', 'editors']);
        $this->assertSame([], $failed);
    }

    /** The administrators make a context, change it and delete it with all that is in it. */
    public function test_a_context_comes_and_goes_through_the_api(): void
    {
        [$first, , $manager] = $this->firstWork();
        $contexts = '/api/v2/'.ApplicationDefinition::current()->context()->api;
        $new = [
            'path' => 'fern', 'name' => ['en' => 'Fern'], 'acronym' => ['en' => 'F'], 'country' => 'IS',
            'contactName' => 'Office', 'contactEmail' => 'office@example.org',
        ];

        $this->postJson($contexts, $new)->assertUnauthorized();
        $this->actAfterConfirming($manager)->postJson($contexts, $new)->assertForbidden();
        $this->actAfterConfirming($this->userWithRole(Role::SiteAdmin, null));
        $counts = fn () => Arr::except($this->rowCounts(), ['users', 'user_settings']);
        $before = $counts();

        $this->postJson($contexts, $new)->assertCreated()->assertJsonPath('data.path', 'fern');
        $this->patchJson("$contexts/fern", ['name' => ['en' => 'Ferns']])->assertOk()->assertJsonPath('data.name.en', 'Ferns');
        $this->getJson($contexts)->assertOk()->assertJsonPath('data.*.path', ['moss', 'fern']);

        $context = Context::query()->where('path', 'fern')->firstOrFail();
        // As the interface sends it, whatever a context is called here.
        $this->putJson("$contexts/order", ['contextIds' => [$context->id, $first->id]])->assertNoContent();
        $this->getJson($contexts)->assertOk()->assertJsonPath('data.*.path', ['fern', 'moss']);

        Announcement::factory()->create(['assoc_id' => $context->id]);
        Category::factory()->for($context)->create();
        // Also one that is in the trash.
        foreach ([Institution::factory(), Institution::factory()->trashed()] as $institution) {
            $institution->for($context)->create()->ipRanges()->create(['ip_string' => '195.113.0.1', 'ip_start' => 3279224833]);
        }
        $this->fillWork(Submission::factory()->create(['context_id' => $context->id])->fresh());
        $directory = ApplicationDefinition::current()->context()->directory;
        Storage::disk('local')->assertExists("$directory/$context->id");

        $this->deleteJson("$contexts/fern")->assertAccepted();
        $this->assertSame($before, $counts(), 'Everything but the people is gone.');
        Storage::disk('local')->assertMissing("$directory/$context->id");
        Storage::disk('local')->assertExists("$directory/$first->id");
    }

    public function test_two_accounts_become_one(): void
    {
        [$user, $into] = User::factory()->count(2)->create()->all();

        app(MergeUsers::class)->handle($user, $into);

        $this->assertModelMissing($user);
    }

    public function test_a_context_has_comments_and_institutions(): void
    {
        [$context, $submission, $manager] = $this->firstWork();
        app(PublishPublication::class)->handle($submission->currentPublication()->firstOrFail(), $manager);
        $public = $this->apiOf($context, "publicComments?submissionId=$submission->id");
        $this->getJson($public)->assertUnauthorized();

        $this->actingAs($manager, 'web')->patchJson($this->apiOf($context, 'settings/comments'), ['enablePublicComments' => true])->assertOk();
        $this->asGuest();
        $id = $this->actingAs(User::factory()->create()->fresh(), 'web')
            ->postJson($this->apiOf($context, 'comments'), ['submissionId' => $submission->id, 'text' => '<p>Well done</p>'])->assertCreated()->json('data.id');
        $this->asGuest();
        $this->getJson($public)->assertOk()->assertJsonCount(0, 'data');

        $this->actingAs($manager, 'web')->postJson($this->apiOf($context, "comments/$id/approve"))->assertOk();
        $this->postJson($this->apiOf($context, 'institutions'), ['name' => ['en' => 'Charles University'], 'ipRanges' => ['195.113.0.0/16']])->assertCreated();
        $institution = $this->getJson($this->apiOf($context, 'institutions'))->assertOk()->assertJsonPath('data.*.name.en', ['Charles University'])->json('data.0.id');
        $this->deleteJson($this->apiOf($context, "institutions/$institution"))->assertNoContent();
        $this->getJson($this->apiOf($context, 'institutions'))->assertOk()->assertJsonPath('data', []);

        $this->asGuest();
        $this->getJson($public)->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($this->apiOf($context, 'institutions'))->assertUnauthorized();
    }

    /** One page for the server. Only the administration is not even shown to others. */
    public function test_the_editorial_interface_has_its_addresses(): void
    {
        $this->withoutVite();
        [$context, , $manager] = $this->firstWork();
        $this->get("/$context->path/management/settings/workflow")->assertRedirect(route('context.login', $context));
        $this->get('/index/admin')->assertRedirect(route('site.login'));

        $this->actingAs($manager, 'web');
        foreach (['dashboard/editorial', 'management/settings/manageEmails', 'management/tools', 'plugins/some/page', 'user/profile', 'dois', 'stats/editorial', 'stats/publications', 'stats/context', 'stats/users', 'stats/counterR5', 'stats/reports'] as $page) {
            $this->get("/$context->path/$page")->assertOk()->assertViewIs('editorial');
        }
        $this->get('/index/admin/contexts')->assertForbidden();
        $this->get("/index/admin/wizard/$context->id")->assertForbidden();

        $this->asGuest();
        $this->actingAs($this->userWithRole(Role::SiteAdmin, null), 'web');
        $config = $this->get('/index/admin/contexts')->assertOk()->assertViewIs('editorial')->viewData('config');
        $this->getJson($config['contextsApiUrl'])->assertOk()->assertJsonPath('data.*.path', [$context->path]);
        $this->get("/index/admin/wizard/$context->id")->assertRedirect(url("$context->path/management/settings/wizard"));

        // Right after an installation this is what there is to do.
        $context->update(['enabled' => false]);
        $this->get('/')->assertRedirect(url('index/admin/contexts'));
        $this->asGuest();
        $this->get('/')->assertOk();
    }

    /** They are in the menu only then. */
    public function test_institutions_are_a_feature_where_their_use_is_counted(): void
    {
        [$context, , $manager] = $this->firstWork();
        $this->actingAs($manager, 'web');
        $this->getJson($this->apiOf($context, 'me'))->assertOk()->assertJsonPath('data.context.features.institutions', false);

        Site::current()->update(['enable_institution_usage_stats' => true]);
        $this->patchJson($this->apiOf($context, 'settings/statistics'), ['enableInstitutionUsageStats' => true])->assertOk();
        $this->getJson($this->apiOf($context, 'me'))->assertOk()->assertJsonPath('data.context.features.institutions', true);
    }

    /** The page of the DOIs is in the menu only then. */
    public function test_dois_are_a_feature_where_something_gets_one(): void
    {
        [$context, , $manager] = $this->firstWork();
        $this->actingAs($manager, 'web');

        foreach ([[true, ['publication'], true], [true, [], false], [false, ['publication'], false]] as [$isEnabled, $types, $expected]) {
            $context->update(['enable_dois' => $isEnabled, 'enabled_doi_types' => $types]);
            $this->getJson($this->apiOf($context, 'me'))->assertOk()->assertJsonPath('data.context.features.dois', $expected);
        }
    }

    public function test_the_site_has_a_website_of_its_own(): void
    {
        [, , $manager] = $this->firstWork();
        $this->actAfterConfirming($manager)->patchJson('/api/v2/site', ['title' => ['en' => 'Bryology']])->assertForbidden();

        $this->actAfterConfirming($this->userWithRole(Role::SiteAdmin, null));
        $this->patchJson('/api/v2/site', ['title' => ['en' => 'Bryology']])->assertOk()->assertJsonPath('data.title.en', 'Bryology');
        $this->postJson('/api/v2/site/announcements', ['title' => ['en' => 'We are online']])->assertCreated();
        $this->postJson('/api/v2/site/highlights', ['title' => ['en' => 'Moss'], 'urlText' => ['en' => 'See'], 'url' => 'https://example.org'])->assertCreated();

        foreach (['announcements', 'highlights'] as $list) {
            $this->getJson("/api/v2/site/$list")->assertOk()->assertJsonCount(1, 'data');
        }

        // As in 3.6, the site has the number of the contexts.
        $this->assertDatabaseHas('announcements', ['assoc_type' => ApplicationDefinition::current()->context()->assocType, 'assoc_id' => null]);
    }

    /** With all plugins of this application switched on at once, readers get their pages. */
    public function test_every_plugin_starts_and_leaves_the_pages_standing(): void
    {
        $plugins = app(PluginManager::class);
        $this->assertNotSame([], $plugins->all());
        $this->assertSame([], $plugins->failures());

        [$context, $submission, $manager] = $this->firstWork();
        Publication::query()->findOrFail($submission->current_publication_id)->update(['title' => ['en' => 'On the growth of moss']]);
        app(PublishPublication::class)->handle($submission->currentPublication()->firstOrFail(), $manager);

        $plugins->withAll(function () use ($context, $submission) {
            foreach (["/$context->path", "/$context->path/".ApplicationDefinition::current()->workPath()."/$submission->id"] as $page) {
                $this->asGuest();
                $this->get($page)->assertOk()->assertSee('</html>', false);
            }
        });
    }

    /** Nothing in the core asks for something that this application does not have. */
    public function test_no_address_fails(): void
    {
        [$context, $submission, $manager] = $this->firstWork();
        $administrator = $this->userWithRole(Role::SiteAdmin, null);
        $ids = ['context' => $context->path, 'locale' => 'en', 'submission' => $submission->id, 'publication' => $submission->current_publication_id, 'user' => $manager->id];
        $failed = [];

        foreach (Router::getRoutes()->getRoutes() as $route) {
            /** @var Route $route */
            if (! in_array('GET', $route->methods(), true)) {
                continue;
            }

            $path = preg_replace_callback('/\{(\w+)\??}/', fn (array $name) => (string) ($ids[$name[1]] ?? 1), $route->uri());

            foreach (['a manager' => $manager, 'an administrator' => $administrator, 'a guest' => null] as $who => $reader) {
                $reader ? $this->actAfterConfirming($reader) : $this->asGuest();
                $response = str_starts_with($path, 'api/') ? $this->getJson("/$path") : $this->get("/$path");

                if ($response->status() >= 500 && $response->status() !== 503) {
                    $failed[] = "/$path as $who: ".Str::limit($response->exception?->getMessage() ?? '', 200);
                }
            }
        }

        $this->assertSame([], $failed);
    }

    public function test_the_api_refuses_what_is_not_utf_8(): void
    {
        $this->firstWork();
        $this->asGuest();
        $this->getJson('/api/v2/search?query=%FF')->assertBadRequest();
        $this->getJson('/api/v2/search?'.http_build_query(['query' => 'été']))->assertOk();
    }

    /** Those of the table in routes/web/site/moved.php of the core. */
    public function test_addresses_of_version_3_lead_to_a_page(): void
    {
        [$context, , $manager] = $this->firstWork();

        foreach (['about/index', 'about/editorialTeamBio/7', 'gateway', 'invitation/create/userRoleAssignment', 'invitation/edit/7', 'login/signIn', 'login/requestResetPassword', 'oai/index', 'search/search', 'sitemap/index', 'user/registerUser', 'user/index', 'user/profile/contact'] as $old) {
            str_starts_with($old, 'login') || $old === 'user/registerUser' ? $this->asGuest() : $this->actAfterConfirming($manager);

            foreach ([$context->path, 'index'] as $owner) {
                $new = $this->get("/$owner/$old?from=mail")->assertMovedPermanently()->headers->get('Location');
                $this->assertContains($this->followingRedirects()->get($new)->getStatusCode(), $owner === 'index' ? [200, 404] : [200], $old);
            }
        }
    }

    /** A plugin that fills a slot, hears an event or implements a contract must notice if it does not exist. */
    public function test_a_plugin_cannot_use_what_is_not_there(): void
    {
        $slots = array_map(fn (string $file) => preg_match_all('/<x-slot-for name="([\w.]+)"/', file_get_contents($file), $names) ? $names[1] : [], $this->views());

        foreach (array_unique(array_merge(...$slots)) as $slot) {
            app(Slots::class)->fill($slot, null, 'nothing', fn () => null);
        }

        $this->assertThrows(fn () => app(Slots::class)->fill('work.nowhere', null, 'nothing', null), InvalidArgumentException::class);
    }

    /** What the code of the application and of the core says exists here, at least in English, and asks for no value that the code does not give. */
    public function test_every_text_exists(): void
    {
        $missing = [];
        $directories = array_filter([app_path(), resource_path('views'), base_path('routes'), Package::path('src'), Package::path('resources/views')], is_dir(...));

        foreach (Finder::create()->files()->name('*.php')->in($directories) as $file) {
            preg_match_all('/__\(\s*\'([\w.-]+)\', \[([^\[\]]*)\]\)/', $file->getContents(), $given, PREG_SET_ORDER);

            foreach ($given as [, $key, $values]) {
                preg_match_all('/\{\$(\w+)\}/', app('translator')->get($key, [], 'en'), $wanted);
                $unknown = array_filter($wanted[1], fn (string $name) => ! str_contains($values, "'$name'"));
                $unknown === [] || $missing[] = "{$file->getRelativePathname()}: $key wants ".implode(', ', $unknown);
            }

            preg_match_all('/(?:__|trans_choice)\(\s*\'([\w-]+(?:\.[\w-]+)+)\'/', $file->getContents(), $keys);

            foreach (array_unique($keys[1]) as $key) {
                if (! app('translator')->has($key, 'en', false)) {
                    $missing[] = "{$file->getRelativePathname()}: $key";
                }
            }
        }

        foreach (app(NotificationTypes::class)->optionalIn(new Context) as $type) {
            app('translator')->has($type->message(), 'en', false) || $missing[] = $type->message();
        }

        $this->assertSame([], $missing);
    }

    /** @return list<string> the files of the pages for readers, those of the application and what it shares */
    private function views(): array
    {
        $directories = array_filter([resource_path('views'), app_path(), Package::path('resources/views')], is_dir(...));

        return array_values(array_map(strval(...), iterator_to_array(Finder::create()->files()->name('*.blade.php')->in($directories))));
    }

    /**
     * @param  Closure(Route): bool  $filter
     * @return list<string>
     */
    private function addressesOfApi(Closure $filter): array
    {
        return collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2') && $filter($route))
            ->map(fn (Route $route) => implode('|', $route->methods()).' '.$route->uri())
            ->values()->all();
    }

    /** In a browser, with the password just typed in: what the administration asks for. */
    private function actAfterConfirming(User $user): static
    {
        $this->asGuest();

        return $this->actingAs($user, 'web')->withSession(['auth.password_confirmed_at' => now()->getTimestamp()])->withHeader('Origin', config('app.url'));
    }

    /** @return array<string, mixed> */
    private function fieldsOf(Model $model): array
    {
        return method_exists($model, 'fields') ? app(FieldRegistry::class)->for($model::class) : [];
    }

    private function byIdentity(WorkflowStage $one, WorkflowStage $other): int
    {
        return $one->value <=> $other->value;
    }
}

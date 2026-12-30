<?php

namespace Pkp\Core\Testing;

use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Package;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Plugins\PluginSettings;

/** The base of the tests of every application: people with roles, plugins that are switched on, and queries that are counted. */
abstract class TestCase extends BaseTestCase
{
    /** With plugins that only tests have. */
    public function createApplication()
    {
        $app = require Application::inferBasePath().'/bootstrap/app.php';
        $app->extend(PluginManager::class, fn () => PluginManager::ofInstallation($app, ...$this->examplePlugins()));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    /** @return list<string> directories. Theirs are for every application: Funding, which docs/refactor/plugins.md explains, and the small Reading Time */
    protected function examplePlugins(): array
    {
        return [Package::path('../plugins/tests')];
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Pages must not need the built scripts and styles.
        $this->withoutVite();
    }

    /**
     * Switch a plugin on in a context, or without one for the whole site.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function enablePlugin(string $name, ?Context $context, array $settings = []): PluginSettings
    {
        return tap(app(PluginManager::class)->settings($name, $context), function (PluginSettings $plugin) use ($settings) {
            $plugin->setEnabled(true);
            $plugin->update($settings);
        });
    }

    protected function createSite(): Site
    {
        return Site::query()->first() ?? Site::create([
            'primary_locale' => 'en',
            'installed_locales' => ['en', 'fr_CA'],
            'supported_locales' => ['en', 'fr_CA'],
        ]);
    }

    /** @return array{Context, Submission, User} a new context with its manager, and a submission that can be published */
    protected function firstWork(): array
    {
        Storage::fake('local');
        Storage::fake('public');
        $this->createSite();
        app(EmailTexts::class)->install(['en']);

        $context = app(CreateContext::class)->handle([
            'path' => 'moss', 'name' => ['en' => 'Moss'], 'acronym' => ['en' => 'M'], 'country' => 'IS', 'contact_name' => 'Office', 'contact_email' => 'office@example.org',
        ], null)->fresh();
        $manager = User::factory()->create()->fresh();
        $group = $context->userGroups()->get()->firstWhere('name_locale_key', 'default.groups.name.manager');
        $manager->memberships()->create(['user_group_id' => $group->id, 'date_start' => now()]);
        $submission = Submission::factory()->create(['context_id' => $context->id, 'stage_id' => WorkflowStage::Production])->fresh();

        if (ApplicationDefinition::current()->section()->isRequired) {
            DB::table('publications')->where('publication_id', $submission->current_publication_id)->update([Section::keyName() => $context->sections()->firstOrFail()->id]);
        }

        return [$context, $submission->fresh(), $manager];
    }

    /**
     * A user with this role in the context.
     *
     * @param  array<string, mixed>  $group  attributes of the user group
     */
    protected function userWithRole(Role $role, ?Context $context, array $group = []): User
    {
        return tap(User::factory()->create()->fresh(), fn (User $user) => $this->giveRole($user, $role, $context, $group));
    }

    /** @param array<string, mixed> $group */
    protected function giveRole(User $user, Role $role, ?Context $context, array $group = []): UserGroup
    {
        $userGroup = UserGroup::factory()->when($context, fn ($factory) => $factory->inStages())->create([...$group, 'role_id' => $role, 'context_id' => $context?->id]);
        $user->memberships()->create(['user_group_id' => $userGroup->id, 'date_start' => now()]);
        app(AccessResolver::class)->forget();

        return $userGroup;
    }

    /**
     * Give the user a role and assign them to the submission with it.
     *
     * @param  array<string, mixed>  $assignment
     * @param  list<WorkflowStage>|null  $stages  all if null
     */
    protected function assign(User $user, Submission $submission, Role $role, array $assignment = [], ?array $stages = null): StageAssignment
    {
        $group = UserGroup::factory()->inStages(...$stages ?? [])->create(['role_id' => $role, 'context_id' => $submission->context_id]);
        $user->memberships()->create(['user_group_id' => $group->id, 'date_start' => now()]);

        return tap(StageAssignment::create([
            'submission_id' => $submission->id,
            'user_group_id' => $group->id,
            'user_id' => $user->id,
            'date_assigned' => now(),
            ...$assignment,
        ]), fn () => app(AccessResolver::class)->forget());
    }

    /** The address of something of the context in the API. */
    protected function apiOf(Context $context, string $path): string
    {
        return '/api/v2/'.ApplicationDefinition::current()->context()->api."/$context->path/$path";
    }

    /** As somebody who has just come. Every request begins anew, as on a server. */
    protected function asGuest(): static
    {
        $this->app['auth']->forgetGuards();
        $this->app->forgetScopedInstances();
        array_map(fn (Route $route) => $route->flushController(), Router::getRoutes()->getRoutes());
        $this->flushSession();

        return $this;
    }

    /**
     * To see whether something leaves nothing behind.
     *
     * @return array<string, int> by table
     */
    protected function rowCounts(): array
    {
        return collect(Schema::getTableListing(DB::connection()->getDriverName() === 'pgsql' ? 'public' : DB::getDatabaseName(), false))
            ->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()])
            ->all();
    }

    /** @return list<string> the queries that this sends */
    protected function queriesOf(Closure $action): array
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $action();
        DB::disableQueryLog();

        return array_column(DB::getQueryLog(), 'query');
    }

    /** The number of queries must not grow with the length of the list. */
    protected function assertSameQueries(string $url, callable $addMore): void
    {
        $queries = function () use ($url) {
            app(AccessResolver::class)->forget();

            return $this->queriesOf(fn () => $this->getJson($url)->assertOk());
        };

        $queries(); // fills the caches
        $before = $queries();
        $addMore();
        $after = $queries();
        $this->assertCount(count($before), $after, implode("\n", $after));
    }
}

<?php

namespace Tests;

use App\Access\AccessResolver;
use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\Site;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserGroup;
use App\Plugins\PluginManager;
use App\Plugins\PluginSettings;
use Closure;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /** With the example plugin of docs/refactor/plugins.md, so that every rule for plugins is tried on it. */
    public function createApplication()
    {
        $app = require dirname(__DIR__).'/bootstrap/app.php';
        $app->extend(PluginManager::class, fn () => new PluginManager($app, $app->basePath('plugins'), $app->basePath('tests/fixtures/example-plugins')));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        // Pages must not need the built scripts and styles.
        $this->withoutVite();
    }

    /**
     * Switch a plugin on in a journal, or without one for the whole site.
     *
     * @param  array<string, mixed>  $settings
     */
    protected function enablePlugin(string $name, ?Journal $journal, array $settings = []): PluginSettings
    {
        return tap(app(PluginManager::class)->settings($name, $journal), function (PluginSettings $plugin) use ($settings) {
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

    /**
     * A user with this role in the journal.
     *
     * @param  array<string, mixed>  $group  attributes of the user group
     */
    protected function userWithRole(Role $role, ?Journal $journal, array $group = []): User
    {
        return tap(User::factory()->create()->fresh(), fn (User $user) => $this->giveRole($user, $role, $journal, $group));
    }

    /** @param array<string, mixed> $group */
    protected function giveRole(User $user, Role $role, ?Journal $journal, array $group = []): UserGroup
    {
        $userGroup = UserGroup::factory()->when($journal, fn ($factory) => $factory->inStages())->create([...$group, 'role_id' => $role, 'context_id' => $journal?->id]);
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

<?php

namespace Tests\Feature\Site;

use App\Models\Issue;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Plugins\PluginManager;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** Pages for readers of one journal, "physics". */
abstract class PageTestCase extends TestCase
{
    use RefreshDatabase;

    protected Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics', 'name' => ['en' => 'Physics Today', 'fr_CA' => 'La physique']]);
    }

    /** As somebody who comes for the first time, after what the test changed. */
    protected function visit(string $url, ?User $as = null): TestResponse
    {
        $this->app->forgetScopedInstances();
        // A route keeps its controller, with the services of the last request.
        array_map(fn (Route $route) => $route->flushController(), Router::getRoutes()->getRoutes());
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return ($as === null ? $this : $this->actingAs($as))->get($url);
    }

    /** @param array<string, mixed> $options */
    protected function choose(array $options): void
    {
        app(PluginManager::class)->settings('eidos', $this->journal)->update($options);
    }

    /** @param array<string, mixed> $attributes */
    protected function issue(array $attributes = []): Issue
    {
        return Issue::factory()->published()->for($this->journal)->create([
            'volume' => 3, 'number' => '2', 'year' => 2025, 'title' => ['en' => 'The Small Ones'], 'show_title' => true, ...$attributes,
        ]);
    }

    /** @param array<string, mixed> $attributes */
    protected function article(array $attributes = [], ?Journal $journal = null): Publication
    {
        $journal ??= $this->journal;
        $section = $journal->sections()->first() ?? Section::factory()->for($journal)->create();

        $publication = Submission::factory()->for($journal)->create()->currentPublication()->firstOrFail();
        $publication->update([
            'section_id' => $section->id, 'status' => PublicationStatus::Published, 'date_published' => now(), ...$attributes,
        ]);

        return $publication;
    }

    protected function queriesFor(string $url): int
    {
        return count($this->queriesOf(fn () => $this->visit($url)->assertOk()));
    }
}

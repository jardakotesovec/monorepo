<?php

namespace Pkp\Core\Tests;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;

/** Plugins of one page do not disturb each other, whichever theme it has. */
final class AllPluginsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return ['the home page' => [''], 'a work' => ['{work}'], 'a page of the frame' => ['about'], 'the search' => ['search?query=moss']];
    }

    #[DataProvider('pages')]
    public function test_pages_with_all_of_them(string $page): void
    {
        Http::preventStrayRequests();
        Queue::fake();
        $this->createSite();
        $context = Context::factory()->create(['path' => 'moss']);
        $work = Submission::factory()->for($context, 'context')->create(['status' => SubmissionStatus::Published]);
        $work->currentPublication()->firstOrFail()->update(['status' => PublicationStatus::Published, 'date_published' => '2026-01-05']);
        $plugins = app(PluginManager::class);

        foreach ($plugins->all() as $plugin) {
            $plugins->settings($plugin->name, $context)->setEnabled(true);
        }

        foreach (app(Themes::class)->all() as $theme) {
            $context->update(['theme_plugin_path' => $theme->name]);
            $this->app->forgetScopedInstances();
            $this->get('/moss/en/'.str_replace('{work}', ApplicationDefinition::current()->workPath()."/$work->id", $page))->assertOk();
        }
    }
}

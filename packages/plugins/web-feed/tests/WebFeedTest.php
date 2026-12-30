<?php

namespace WebFeed\Tests;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

/** That it works in every application. The formats are tried in tests/Feature/Plugins/FeedTest.php of OJS. */
final class WebFeedTest extends TestCase
{
    use RefreshDatabase;

    private const string ADDRESS = '/moss/en/gateway/plugin/WebFeedGatewayPlugin';

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->context = Context::factory()->create(['path' => 'moss', 'name' => ['en' => 'Moss']]);
        $this->enablePlugin('web-feed', $this->context);
    }

    public function test_the_feed_has_what_changed_last_first(): void
    {
        $older = $this->work('Peat', '2026-03-01 10:00:00');
        $this->work('Fern', '2026-03-02 10:00:00');
        $older->currentPublication->categories()->attach(Category::factory()->for($this->context, 'context')->create(['title' => ['en' => 'Bogs']]));

        $feed = $this->get(self::ADDRESS.'/atom')->assertOk()->assertHeader('Content-Type', 'application/atom+xml; charset=utf-8')
            ->assertSeeInOrder(['<updated>2026-03-02T10:00:00+00:00</updated>', 'Fern', 'Peat'], false);
        $feed->assertSee('scheme="'.ApplicationDefinition::current()->homepage().'category/category"', false)->assertSee('term="Bogs"', false)
            ->assertSee("<id>{$older->currentPublication->url()}</id>", false);
        $this->get(self::ADDRESS.'/rss2')->assertOk()->assertSee('Fern');
        $this->get(self::ADDRESS.'/rss')->assertOk()->assertSee('<dc:publisher>Moss</dc:publisher>', false);
    }

    public function test_pages_lead_to_it(): void
    {
        $this->context->update(['sidebar' => ['webfeedblockplugin']]);

        $this->get('/moss/en')->assertOk()->assertSee('Latest publications (Atom)')->assertSee('http://localhost'.self::ADDRESS.'/atom"', false);
        $this->app->forgetScopedInstances();
        $this->get('/moss/en/about')->assertOk()->assertDontSee('Latest publications (Atom)')->assertSee(self::ADDRESS.'/rss2', false);

        $this->enablePlugin('web-feed', $this->context, ['display_page' => 'all']);
        $this->app->forgetScopedInstances();
        $this->get('/moss/en/about')->assertOk()->assertSee('Latest publications (Atom)');
    }

    public function test_there_is_none_where_it_is_switched_off(): void
    {
        $this->enablePlugin('web-feed', $this->context)->setEnabled(false);
        $this->app->forgetScopedInstances();

        $this->get(self::ADDRESS.'/atom')->assertNotFound();
        $this->get('/moss/en')->assertOk()->assertDontSee('WebFeedGatewayPlugin', false);
    }

    private function work(string $title, string $changed): Submission
    {
        $submission = Submission::factory()->for($this->context, 'context')->create(['status' => SubmissionStatus::Published, 'last_modified' => $changed]);
        $submission->currentPublication()->firstOrFail()->update(['title' => ['en' => $title], 'status' => PublicationStatus::Published, 'date_published' => '2026-01-05']);
        $submission->newQuery()->whereKey($submission->id)->toBase()->update(['last_modified' => $changed]);

        return $submission->refresh();
    }
}

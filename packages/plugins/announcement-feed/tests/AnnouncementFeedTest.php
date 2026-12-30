<?php

namespace AnnouncementFeed\Tests;

use Pkp\Core\Models\Announcement;
use Pkp\Core\Models\Context;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

/** That it works in every application. The formats are tried in tests/Feature/Plugins/FeedTest.php of OJS. */
final class AnnouncementFeedTest extends TestCase
{
    use RefreshDatabase;

    private const string ADDRESS = '/moss/en/gateway/plugin/AnnouncementFeedGatewayPlugin';

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->context = Context::factory()->create(['path' => 'moss', 'enable_announcements' => true]);
        $this->enablePlugin('announcement-feed', $this->context);
    }

    public function test_the_feed_has_the_announcements_and_pages_lead_to_it(): void
    {
        Announcement::factory()->for($this->context, 'context')->create(['title' => ['en' => 'A new catalog'], 'date_posted' => now()->subDay(), 'date_expire' => null]);

        $this->get(self::ADDRESS.'/atom')->assertOk()->assertHeader('Content-Type', 'application/atom+xml; charset=utf-8')->assertSee('A new catalog');

        $this->app->forgetScopedInstances();
        $this->get('/moss/en')->assertOk()->assertSee('href="http://localhost'.self::ADDRESS.'/atom"', false);
    }

    public function test_the_block_leads_to_the_feeds(): void
    {
        $this->context->update(['sidebar' => ['announcementfeedblockplugin']]);

        $this->get('/moss/en/about')->assertOk()->assertSee(self::ADDRESS.'/rss2', false);
    }

    public function test_there_is_none_where_it_is_switched_off(): void
    {
        $this->enablePlugin('announcement-feed', $this->context)->setEnabled(false);
        $this->app->forgetScopedInstances();

        $this->get(self::ADDRESS.'/atom')->assertNotFound();
        $this->get('/moss/en')->assertOk()->assertDontSee('AnnouncementFeedGatewayPlugin', false);
    }
}

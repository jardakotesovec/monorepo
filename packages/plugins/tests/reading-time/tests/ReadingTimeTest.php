<?php

namespace ReadingTime\Tests;

use Pkp\Core\Testing\HasPublishedWork;
use Pkp\Core\Testing\TestCase;

/** Runs in every application, as the plugin does. */
final class ReadingTimeTest extends TestCase
{
    use HasPublishedWork;

    private string $version;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enablePlugin('reading-time', $this->context);
        $this->version = $this->apiOf($this->context, "submissions/{$this->submission->id}/publications/{$this->submission->current_publication_id}");
    }

    public function test_readers_see_it_unless_the_context_does_not_want_it(): void
    {
        $this->actingAs($this->manager)->patchJson($this->version, ['readingTime' => '12 hours'])->assertOk()->assertJsonPath('data.readingTime', '12 hours');
        $this->publish();
        $this->pageOfWork()->assertOk()->assertSeeTextInOrder(['Reading time', '12 hours']);

        $this->actingAs($this->manager)->patchJson($this->apiOf($this->context, 'plugins/reading-time/settings'), ['isShown' => false])->assertOk();
        $this->pageOfWork()->assertOk()->assertDontSee('Reading time');
    }

    public function test_publishing_writes_it_into_the_history(): void
    {
        $this->publication()->update(['reading_time' => '12 hours']);
        $this->publish();

        $this->actingAs($this->manager)->getJson($this->apiOf($this->context, "submissions/{$this->submission->id}/activity"))->assertOk()
            ->assertSee('Published with the reading time 12 hours.');
    }

    public function test_it_is_not_there_where_the_plugin_is_off(): void
    {
        $this->enablePlugin('reading-time', $this->context)->setEnabled(false);
        $this->app->forgetScopedInstances();

        $this->actingAs($this->manager)->getJson($this->version)->assertOk()->assertJsonMissingPath('data.readingTime');
    }
}

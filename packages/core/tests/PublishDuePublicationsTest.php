<?php

namespace Pkp\Core\Tests;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Pkp\Core\Actions\Publications\PublishDuePublications;
use Pkp\Core\Actions\Publications\SchedulePublication;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use RuntimeException;

final class PublishDuePublicationsTest extends TestCase
{
    use RefreshDatabase;

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->context = Context::factory()->create();
        // The decisions that go with publishing are in the name of a manager.
        $this->userWithRole(Role::Manager, $this->context);
    }

    public function test_versions_go_online_when_their_day_has_come(): void
    {
        $overdue = $this->scheduled(today()->subWeek());
        $due = $this->scheduled(today());
        $later = $this->scheduled(today()->addDay());
        $queued = Submission::factory()->for($this->context, 'context')->create()->currentPublication()->firstOrFail();
        $queued->update(['date_published' => today()->subDay()]);
        $contexts = [];
        Event::listen(PublicationPublished::class, function () use (&$contexts) {
            $contexts[] = app(CurrentContext::class)->id();
        });

        app(PublishDuePublications::class)->handle();

        $this->assertSame([PublicationStatus::Published, PublicationStatus::Published, PublicationStatus::Scheduled, PublicationStatus::Queued],
            array_map(fn (Publication $version) => $version->fresh()->status, [$overdue, $due, $later, $queued]));
        $this->assertTrue($overdue->fresh()->date_published->isSameDay(today()->subWeek()), 'It keeps its date.');
        $this->assertSame([$this->context->id, $this->context->id], $contexts, 'Plugins of the context hear of it.');

        $this->travelTo(today()->addDay()->addHour());
        app(PublishDuePublications::class)->handle();
        $this->assertSame(PublicationStatus::Published, $later->fresh()->status);
    }

    public function test_nothing_happens_in_a_context_that_is_not_enabled(): void
    {
        $version = $this->scheduled(today());
        $this->context->update(['enabled' => false]);

        app(PublishDuePublications::class)->handle();

        $this->assertSame(PublicationStatus::Scheduled, $version->fresh()->status);
    }

    /** It would be refused, and written to the log every hour. */
    public function test_what_was_declined_since_then_is_left_alone(): void
    {
        $version = $this->scheduled(today());
        $version->submission->update(['status' => SubmissionStatus::Declined]);
        Exceptions::fake();

        app(PublishDuePublications::class)->handle();

        $this->assertSame(PublicationStatus::Scheduled, $version->fresh()->status);
        Exceptions::assertNothingReported();
    }

    public function test_one_that_is_refused_does_not_stop_the_others(): void
    {
        $refused = $this->scheduled(today()->subDay());
        $next = $this->scheduled(today());
        Event::listen(PublicationPublished::class, fn (PublicationPublished $event) => throw_if($event->publication->is($refused), new RuntimeException('Not this one.')));
        Exceptions::fake();

        app(PublishDuePublications::class)->handle();

        $this->assertSame(PublicationStatus::Scheduled, $refused->fresh()->status);
        $this->assertSame(PublicationStatus::Published, $next->fresh()->status);
        Exceptions::assertReported(RuntimeException::class);
    }

    private function scheduled(CarbonInterface $date): Publication
    {
        $version = Submission::factory()->for($this->context, 'context')->create()->currentPublication()->firstOrFail();
        $version->update(['date_published' => $date]);
        app(SchedulePublication::class)->handle($version, null);

        return $version;
    }
}

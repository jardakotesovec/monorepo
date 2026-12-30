<?php

namespace Pkp\Core\Testing;

use Illuminate\Testing\TestResponse;
use Pkp\Core\Actions\Publications\PublishPublication;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\CurrentContext;

/**
 * For tests of a plugin that is for every application: a context with a manager and an article, book or preprint, which
 * publish() puts online.
 */
trait HasPublishedWork
{
    use RefreshDatabase;

    protected Context $context;

    protected User $manager;

    protected Submission $submission;

    /** Called by Laravel before each test. */
    protected function setUpHasPublishedWork(): void
    {
        [$this->context, $this->submission, $this->manager] = $this->firstWork();
    }

    protected function publication(): Publication
    {
        return $this->submission->currentPublication()->firstOrFail();
    }

    /** With the plugins of the context, which hear of it. */
    protected function publish(): void
    {
        app(CurrentContext::class)->run($this->context, fn () => app(PublishPublication::class)->handle($this->publication(), $this->manager));
    }

    /** What a reader sees. Not found before publish(). */
    protected function pageOfWork(): TestResponse
    {
        return $this->asGuest()->get("/{$this->context->path}/".ApplicationDefinition::current()->workPath()."/{$this->submission->id}");
    }
}

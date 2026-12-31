<?php

namespace Tests\Feature;

use Pkp\Core\Auth\StartPage;
use Pkp\Core\Context\CommonSettings;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\ChecksApplication;
use Pkp\Core\Testing\TestCase;
use Pkp\Galleys\Galley;

/** What every application on the core has to show, see ChecksApplication. */
final class ApplicationTest extends TestCase
{
    use ChecksApplication;

    protected function fillWork(Submission $submission): void
    {
        $galley = Galley::create(['publication_id' => $submission->current_publication_id, 'label' => 'PDF', 'locale' => 'en', 'seq' => 1]);
        EventLogEntry::factory()->create(['assoc_type' => $galley->getMorphClass(), 'assoc_id' => $galley->id]);
    }

    /** A server can have roles of this level, e.g. from before, but no list of reviews. */
    public function test_reviewers_begin_on_the_website_or_with_their_own_preprints(): void
    {
        $server = Context::factory()->create(['path' => 'moss', 'enabled' => true]);
        $reviewer = $this->userWithRole(Role::Reviewer, $server);
        $this->assertNull(StartPage::dashboard($reviewer, $server));

        $this->giveRole($reviewer, Role::Author, $server);
        $this->app->forgetScopedInstances();
        $this->assertSame('/dashboard/mySubmissions', StartPage::dashboard($reviewer->fresh(), $server));
    }

    /** Nobody reviews or pays. */
    protected function settingsNotOffered(): array
    {
        return [...CommonSettings::fields()['review'], 'reviewer_suggestions_help', 'currency', 'online_issn', 'print_issn', 'publisher_institution'];
    }
}

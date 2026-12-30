<?php

namespace Tests\Feature;

use Pkp\Core\Context\CommonSettings;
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

    /** Nobody reviews or pays. */
    protected function settingsNotOffered(): array
    {
        return [...CommonSettings::fields()['review'], 'reviewer_suggestions_help', 'currency', 'online_issn', 'print_issn', 'publisher_institution'];
    }
}

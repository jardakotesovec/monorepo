<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Submission;
use Pkp\Core\Testing\ChecksApplication;
use Pkp\Core\Testing\TestCase;

/** What every application on the core has to show, see ChecksApplication. */
final class ApplicationTest extends TestCase
{
    use ChecksApplication;

    protected function fillWork(Submission $submission): void
    {
        $publication = $submission->currentPublication;
        $chapter = Chapter::create(['publication_id' => $publication->id, 'title' => ['en' => 'Moss'], 'seq' => 1]);
        $format = PublicationFormat::create(['publication_id' => $publication->id, 'name' => ['en' => 'PDF'], 'entry_key' => PublicationFormat::DIGITAL, 'seq' => 1]);

        foreach ([$chapter, $format] as $part) {
            EventLogEntry::factory()->create(['assoc_type' => $part->getMorphClass(), 'assoc_id' => $part->id]);
        }
    }

    /** ISSNs are those of a series. */
    protected function settingsNotOffered(): array
    {
        return ['abbreviation', 'online_issn', 'print_issn', 'publisher_institution', 'publishing_mode', 'enable_oai'];
    }
}

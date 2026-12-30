<?php

namespace Tests\Feature;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Testing\ChecksHostileValues;
use Pkp\Core\Testing\TestCase;

/** The pages of a press whose texts have scripts in them. */
final class HostileValuesTest extends TestCase
{
    use ChecksHostileValues;

    private function contentsOf(Publication $publication): array
    {
        $series = Series::create(['press_id' => $this->context->id, 'path' => 'mosses', 'seq' => 1, 'title' => ['en' => 'Mosses']]);
        $publication->update(['series_id' => $series->id]);
        $format = ['publication_id' => $publication->id, 'name' => ['en' => 'PDF'], 'entry_key' => PublicationFormat::DIGITAL, 'is_available' => true, 'is_approved' => true, 'seq' => 1];

        return [
            $series,
            ReviewerSuggestion::factory()->create(['submission_id' => $publication->submission_id]),
            Chapter::create(['publication_id' => $publication->id, 'title' => ['en' => 'Mosses'], 'has_page' => true, 'seq' => 1]),
            PublicationFormat::create([...$format, 'remote_url' => 'https://example.org/moss']),
        ];
    }
}

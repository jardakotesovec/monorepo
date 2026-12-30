<?php

namespace Tests\Feature\Site;

use Pkp\Core\Models\Publication;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Testing\ChecksHostileValues;
use Pkp\Core\Testing\TestCase;
use Pkp\Galleys\Galley;

/** The pages of a journal whose texts have scripts in them. */
final class HostileValuesTest extends TestCase
{
    use ChecksHostileValues;

    public static function themes(): array
    {
        return ['default' => ['default'], 'eidos' => ['eidos']];
    }

    private function contentsOf(Publication $publication): array
    {
        return [
            $publication->section,
            ReviewerSuggestion::factory()->create(['submission_id' => $publication->submission_id]),
            Galley::factory()->remote()->create(['publication_id' => $publication->id]),
        ];
    }
}

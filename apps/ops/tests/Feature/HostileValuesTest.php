<?php

namespace Tests\Feature;

use App\Enums\RelationStatus;
use Pkp\Core\Models\Publication;
use Pkp\Core\Testing\ChecksHostileValues;
use Pkp\Core\Testing\TestCase;
use Pkp\Galleys\Galley;

/** The pages of a server whose texts have scripts in them. */
final class HostileValuesTest extends TestCase
{
    use ChecksHostileValues;

    private function contentsOf(Publication $publication): array
    {
        $publication->update(['relation_status' => RelationStatus::Published]);

        return [$publication->section, Galley::factory()->remote()->create(['publication_id' => $publication->id])];
    }
}

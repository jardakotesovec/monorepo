<?php

namespace Tests\Feature\Access;

use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Testing\ChecksHiddenWork;
use Pkp\Core\Testing\TestCase;
use Pkp\Galleys\Galley;

/** Nobody reads anything of an article that is not published. */
final class HiddenArticleTest extends TestCase
{
    use ChecksHiddenWork;

    private function addContent(Publication $publication): array
    {
        $galley = Galley::factory()->create(['publication_id' => $publication->id, 'label' => self::SECRET, 'submission_file_id' => null]);
        $file = $this->writeFile(['file_stage' => FileStage::Galley, 'assoc_type' => $galley->getMorphClass(), 'assoc_id' => $galley->id]);
        $galley->update(['submission_file_id' => $file->id]);

        return ['galley' => $galley->id, 'file' => $file->id];
    }
}

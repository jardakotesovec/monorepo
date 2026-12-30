<?php

namespace Tests\Feature\Access;

use App\Enums\SalesType;
use App\Files\Terms;
use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Testing\ChecksHiddenWork;
use Pkp\Core\Testing\TestCase;

/** Nobody reads anything of a book that is not in the catalog. */
final class HiddenBookTest extends TestCase
{
    use ChecksHiddenWork;

    private function addContent(Publication $publication): array
    {
        $chapter = Chapter::create(['publication_id' => $publication->id, 'title' => ['en' => self::SECRET], 'has_page' => true, 'seq' => 1]);
        $format = PublicationFormat::create([
            'publication_id' => $publication->id, 'name' => ['en' => self::SECRET], 'entry_key' => PublicationFormat::DIGITAL, 'is_available' => true, 'is_approved' => true, 'seq' => 1,
        ]);
        $file = $this->writeFile(['file_stage' => FileStage::Galley, 'assoc_type' => $format->getMorphClass(), 'assoc_id' => $format->id, 'chapter_id' => $chapter->id]);
        Terms::set($file, SalesType::OpenAccess);

        return ['chapter' => $chapter->id, 'publicationFormat' => $format->id, 'format' => $format->id, 'file' => $file->id];
    }
}

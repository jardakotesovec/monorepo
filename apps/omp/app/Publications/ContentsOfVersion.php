<?php

namespace App\Publications;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Pkp\Core\Actions\Files\CopyFileToVersion;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Publications\VersionCopy;

/** The chapters and the publication formats, together because a file of a format can be the text of a chapter. */
final readonly class ContentsOfVersion
{
    public function __construct(private CopyFileToVersion $copyFile) {}

    /** To a new version, see CreateVersion. */
    public function copy(VersionCopy $copy): void
    {
        $this->copyFormats($copy, $this->copyChapters($copy));
    }

    /** @return array<int, int> the chapters of the new version by those that they were copied from */
    private function copyChapters(VersionCopy $copy): array
    {
        $copies = [];

        foreach ($copy->source->chapters()->with('authors')->get() as $chapter) {
            $new = $chapter->replicate($copy->keepsDois ? null : ['doi_id'])->setRelations([])->fill([
                'publication_id' => $copy->version->id,
                'source_chapter_id' => $chapter->sourceId(),
                'primary_contact_id' => $copy->contributorIds[$chapter->primary_contact_id] ?? null,
            ]);
            $new->save();
            $new->setAuthors($chapter->authors->map(fn (Contributor $author) => $copy->contributorIds[$author->id])->values()->all());
            $copies[$chapter->id] = $new->id;
        }

        return $copies;
    }

    /** @param array<int, int> $chapters */
    private function copyFormats(VersionCopy $copy, array $chapters): void
    {
        foreach ($copy->source->publicationFormats()->with(['files', ...PublicationFormat::PRODUCT_PARTS])->get() as $format) {
            $new = $format->replicate($copy->keepsDois ? null : ['doi_id'])->setRelations([])->fill(['publication_id' => $copy->version->id]);
            $new->save();

            foreach (PublicationFormat::PRODUCT_PARTS as $part) {
                $new->$part()->saveMany($format->$part->map->replicate());
            }

            foreach ($format->files as $file) {
                $this->copyFile->handle($file, $new)->update([
                    // Who bought the old one can read this one, too, see Purchases.
                    'source_submission_file_id' => $file->id,
                    'chapter_id' => $chapters[$file->chapter_id] ?? null,
                    'doi_id' => $copy->keepsDois ? $file->doi_id : null,
                ]);
            }
        }
    }
}

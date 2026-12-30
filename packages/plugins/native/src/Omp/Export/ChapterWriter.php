<?php

namespace NativeXml\Omp\Export;

use App\Models\Chapter;
use NativeXml\Export\Writer;
use NativeXml\Omp\MonographFormat;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;

/** Writes the chapters of a version. Their authors and files are in the file already. */
final readonly class ChapterWriter
{
    /** @param list<int> $files ids of the submission files that were written */
    public function write(Writer $writer, Publication $version, array $files): void
    {
        if ($version->chapters->isEmpty()) {
            return;
        }

        // Also what the authors sent in for a chapter.
        $chapterOf = $version->submission->files->whereIn('submission_file_id', $files)->pluck('chapter_id', 'submission_file_id');

        $writer->xml->open('chapters');
        $version->chapters->each(fn (Chapter $chapter) => $this->writeChapter($writer, $chapter, $chapterOf->filter(fn (?int $id) => $id === $chapter->id)->keys()->all()));
        $writer->xml->close();
    }

    /** @param list<int> $files its own */
    private function writeChapter(Writer $writer, Chapter $chapter, array $files): void
    {
        $xml = $writer->xml;
        $xml->open('chapter', ['seq' => (int) $chapter->seq, 'id' => $chapter->id]);

        if ($chapter->source_chapter_id !== null) {
            $xml->instruction(MonographFormat::SOURCE_CHAPTER, (string) $chapter->source_chapter_id);
        }

        $writer->identifiers($chapter->id, $chapter->publisher_id, $chapter->doi);
        $writer->furtherIdentifiers($chapter);
        $writer->pluginFields($chapter);

        $xml->localized('title', $chapter->title);
        $xml->localized('abstract', $chapter->abstract);
        $xml->localized('subtitle', $chapter->subtitle);
        $xml->leaf('pages', $chapter->pages);
        $chapter->authors->each(fn (Contributor $author, int $position) => $xml->open('chapterAuthor', ['author_id' => $author->id, 'seq' => $position])->close());

        foreach ($files as $file) {
            $xml->open('submission_file_ref', ['id' => $file])->close();
        }

        $xml->close();
    }
}

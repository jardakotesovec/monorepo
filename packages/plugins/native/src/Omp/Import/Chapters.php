<?php

namespace NativeXml\Omp\Import;

use App\Models\Chapter;
use NativeXml\Import\Session;
use NativeXml\Import\SubmissionFiles;
use NativeXml\Omp\MonographFormat;
use Pkp\Core\ImportExport\Xml\Element;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;

/** Takes the chapters of one book out of the file. */
final class Chapters
{
    /** @var array<string, Chapter> the first of each, by its number in the file. Later versions have the same chapter again */
    private array $sources = [];

    public function __construct(private readonly Session $session) {}

    /** @param array<string, list<SubmissionFile>> $filesOfFormats those of the version, by their number in the file */
    public function take(Element $element, Publication $version, array $filesOfFormats, SubmissionFiles $files): void
    {
        $chapterOf = [];

        foreach ($element->allIn('chapters', 'chapter') as $position => $each) {
            $chapter = $this->takeChapter($each, $position, $version);

            foreach ($each->all('submission_file_ref') as $reference) {
                $number = $reference->attribute('id') ?? '';

                foreach ($filesOfFormats[$number] ?? array_filter([$files->find($number)]) as $file) {
                    $chapterOf[$file->id] = [$file, $chapter];
                }
            }
        }

        // All chapters can name the file of the whole book. It belongs to the last of them, and is saved once.
        foreach ($chapterOf as [$file, $chapter]) {
            $file->update(['chapter_id' => $chapter->id]);
        }
    }

    private function takeChapter(Element $element, int $position, Publication $version): Chapter
    {
        $locale = $version->submission->locale;
        // Only files of this version say which chapters are the same.
        $number = $element->notes[MonographFormat::SOURCE_CHAPTER] ?? $element->attribute('id') ?? "none-{$version->id}-$position";

        $chapter = $version->chapters()->create([
            'seq' => Session::seq($element->attribute('seq'), $position),
            'source_chapter_id' => ($this->sources[$number] ?? null)?->id,
            'title' => $element->localized('title', $locale),
            'subtitle' => $element->localized('subtitle', $locale),
            'abstract' => $element->localized('abstract', $locale),
            'pages' => $this->session->valid($element->text('pages'), ['max:255']),
            'publisher_id' => $this->session->identifiers->publisherId($element),
            'doi_id' => $this->session->identifiers->doi($element, $this->session)?->id,
        ]);
        $this->sources[$number] ??= $chapter;

        $this->session->identifiers->takeFurther($element, $chapter, $this->session);
        $this->session->pluginFields->take($element, $chapter, $this->session);
        $chapter->setAuthors($this->authors($element, $chapter));

        return $chapter;
    }

    /** @return list<int> ids of contributors of the version, in their order in the chapter */
    private function authors(Element $element, Chapter $chapter): array
    {
        $authors = collect($element->all('chapterAuthor'))
            ->sortBy(fn (Element $author) => (int) $author->attribute('seq'))
            ->map(fn (Element $author) => ($this->session->contributors[$author->attribute('author_id') ?? ''] ?? null)?->id);

        if ($authors->contains(null)) {
            $this->session->warning('plugins.importexport.native.import.warning.chapterAuthorMissing', ['title' => (string) $chapter->title]);
        }

        return $authors->filter()->unique()->values()->all();
    }
}

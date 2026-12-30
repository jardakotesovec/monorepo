<?php

namespace App\Identifiers;

use App\Models\Chapter;
use App\Models\PublicationFormat;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Dois\DoiEntry;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Identifiers\Pattern;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;

/** Books, their chapters, their publication formats, and the files of these. */
final class KindsOfPresses implements DoiItems, IdentifiedKinds
{
    public const string CHAPTER = 'chapter';

    public function types(): array
    {
        return [
            IdentifiedKind::WORK => 'publications',
            self::CHAPTER => 'publications.chaptersWithPage',
            IdentifiedKind::REPRESENTATION => 'publications.publicationFormats',
            IdentifiedKind::FILE => 'publications.publicationFormats.files',
        ];
    }

    public function of(Model $book): array
    {
        /** @var Publication $book */
        $book->loadMissing('chaptersWithPage', 'publicationFormats.files');
        $isPublished = $book->isPublished();
        $entries = [new DoiEntry(IdentifiedKind::WORK, $book, __('common.publication'), $book, $isPublished, sameAs: '')];

        foreach ($book->chaptersWithPage as $chapter) {
            $entries[] = new DoiEntry(self::CHAPTER, $chapter, $chapter->fullTitle(), $book, $isPublished, sameAs: (string) $chapter->sourceId());
        }

        foreach ($book->publicationFormats as $format) {
            $label = __('manager.dois.formatIdentifier.file', ['format' => (string) $format->name]);
            $entries[] = new DoiEntry(IdentifiedKind::REPRESENTATION, $format, $label, $book, $isPublished, sameAs: self::nameOf($format));
        }

        foreach ($book->publicationFormats as $format) {
            foreach ($format->files as $file) {
                // Two formats can have files with the same name. Nothing says from which file one was copied.
                $entries[] = new DoiEntry(IdentifiedKind::FILE, $file, "$format->name / $file->name", $book, $isPublished, sameAs: self::nameOf($format).' '.self::nameOf($file));
            }
        }

        return $entries;
    }

    public function in(Press $press): array
    {
        $books = $press->submissions()->getQuery()->select('submissions.submission_id');
        $ofBooks = fn (Builder $versions) => $versions->whereIn('publications.submission_id', $books);

        return [
            new IdentifiedKind(IdentifiedKind::WORK, Publication::query()->whereIn('publications.submission_id', $books), 'publication'),
            new IdentifiedKind(self::CHAPTER, Chapter::query()->whereHas('publication', $ofBooks), 'chapter'),
            new IdentifiedKind(IdentifiedKind::REPRESENTATION, PublicationFormat::query()->whereHas('publication', $ofBooks), 'representation'),
            new IdentifiedKind(IdentifiedKind::FILE, SubmissionFile::query()->whereIn('submission_files.submission_id', $books), 'file'),
        ];
    }

    /** %p initials of the press, %m number of the submission, %c of the chapter, %f of the format, %s of the file, and %x the publisher id. */
    public function symbols(Model $item, Press $press): array
    {
        return [
            '%p' => Pattern::initials($press),
            '%x' => $item->getAttribute('publisher_id'),
            '%m' => $item instanceof SubmissionFile ? $item->submission_id : IdentifiedKind::versionOf($item)?->submission_id,
            '%c' => $item instanceof Chapter ? $item->id : null,
            '%f' => match (true) {
                $item instanceof PublicationFormat => $item->id,
                $item instanceof SubmissionFile && $item->owner instanceof PublicationFormat => $item->owner->id,
                default => null,
            },
            '%s' => $item instanceof SubmissionFile ? $item->id : null,
        ];
    }

    /**
     * Where a DOI of the item leads to, for plugins that register it. A chapter with a DOI has a page, which keeps its address in
     * later versions. Formats have a place on the page of the book.
     */
    public static function address(Model $item): string
    {
        /** @var Publication $book */
        $book = IdentifiedKind::versionOf($item);

        return $book->addressForDoi().match (true) {
            $item instanceof Chapter => "/chapter/{$item->sourceId()}",
            $item instanceof PublicationFormat => "#format-$item->id",
            $item instanceof SubmissionFile && $item->owner instanceof PublicationFormat => "#format-{$item->owner->id}",
            default => '',
        };
    }

    private static function nameOf(PublicationFormat|SubmissionFile $item): string
    {
        return implode(' ', $item->name->all());
    }
}

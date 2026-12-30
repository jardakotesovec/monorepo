<?php

namespace CitationStyles\Omp;

use App\Enums\WorkType;
use App\Publications\BookFacts;
use App\Queries\ChapterPage;
use CitationStyles\CitationData;
use CitationStyles\Cited;
use CitationStyles\KindOfWork;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Models\Context;

/** A chapter in a book, for which the book stands as what it appeared in. */
final class Chapter extends KindOfWork
{
    public function __construct(private readonly ChapterPage $page) {}

    public static function cite(ChapterPage $page): Cited
    {
        $chapter = $page->chapter;

        return new Cited(
            work: $page->book,
            kind: new self($page),
            title: e($chapter->fullTitle()),
            contributors: $chapter->authors,
            date: $page->published(),
            firstDate: $page->firstPublished(),
            doi: $page->doi?->doi,
            url: $page->currentUrl(...),
            page: $chapter->url(),
            abstract: $chapter->abstract,
            part: ['chapterId' => $chapter->sourceId()],
        );
    }

    public function placeOf(Context $context): ?string
    {
        return $context->getAttribute('location');
    }

    public function csl(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return [
            'type' => 'chapter',
            'author' => $this->authors($data),
            'container-title' => $this->bookTitle($data),
            'container-author' => $this->authorsOfBook($data),
            'editor' => $data->names(ContributorRoleType::Editor, $data->work->publication->contributors),
            'translator' => $data->names(ContributorRoleType::Translator, $data->work->publication->contributors),
            'publisher' => $data->context,
            'page' => $this->page->chapter->pages,
            'collection-title' => $facts->container,
            'collection-number' => $facts->volume,
        ];
    }

    public function ris(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return [
            'TY' => 'CHAP',
            'AU' => $this->authors($data),
            'A2' => $data->names(ContributorRoleType::Editor, $data->work->publication->contributors),
            'A4' => $data->names(ContributorRoleType::Translator, $data->work->publication->contributors),
            'T2' => $this->bookTitle($data),
            'PB' => $data->context,
            'SP' => $this->page->chapter->pages,
            'T3' => $facts->container,
            'M1' => $facts->volume,
            'SN' => [...BookFacts::isbns($data->work->publication), ...$facts->issns],
        ];
    }

    public function bibtex(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return ['incollection', [
            'author' => $this->authors($data),
            'booktitle' => $this->bookTitle($data),
            'editor' => $data->names(ContributorRoleType::Editor, $data->work->publication->contributors),
            'translator' => $data->names(ContributorRoleType::Translator, $data->work->publication->contributors),
            'publisher' => $data->context,
            'pages' => $this->page->chapter->pages,
            'series' => $facts->container,
            'volume' => $facts->volume,
            'isbn' => BookFacts::isbns($data->work->publication)[0] ?? null,
            'issn' => $facts->issns[0] ?? null,
        ]];
    }

    private function bookTitle(CitationData $data): string
    {
        return $data->metadata::plain($data->work->publication->fullTitle());
    }

    /**
     * Where nobody has the role of an author, those who are named with the chapter wrote it: an editor of the book has only
     * that role.
     *
     * @return list<array{family: string, given?: string}>
     */
    private function authors(CitationData $data): array
    {
        return $data->names(ContributorRoleType::Author) ?: $data->names(ContributorRoleType::Editor);
    }

    /**
     * Only if they are others than those of the chapter. In an edited volume they are the authors of its chapters.
     *
     * @return list<array{family: string, given?: string}>
     */
    private function authorsOfBook(CitationData $data): array
    {
        $names = $data->names(ContributorRoleType::Author, $data->work->publication->contributors);

        return $data->work->submission->getAttribute('work_type') === WorkType::EditedVolume || $names === $this->authors($data) ? [] : $names;
    }
}

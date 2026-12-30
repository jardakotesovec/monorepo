<?php

namespace CitationStyles\Ojs;

use CitationStyles\CitationData;
use CitationStyles\KindOfWork;
use DateTimeInterface;
use Pkp\Core\Models\Publication;

/** An article in an issue of a journal. */
final class Article extends KindOfWork
{
    public function dateOf(Publication $version): ?DateTimeInterface
    {
        return $version->issue?->date_published;
    }

    public function csl(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return [
            'type' => 'article-journal',
            'container-title' => $data->context,
            'container-title-short' => $data->metadata->contextAbbreviation(),
            'volume' => $facts->volume,
            'issue' => $facts->number,
            'section' => $this->section($data),
            'page' => $facts->pages,
            'number' => $data->work->publication->article_number,
        ];
    }

    public function ris(CitationData $data): array
    {
        $facts = $data->metadata->facts();
        [$first, $last] = $data->metadata->work->pageRange() ?? [null, null];

        return [
            'TY' => 'JOUR',
            'JF' => $data->context,
            'JA' => $data->metadata->contextAbbreviation(),
            'VL' => $facts->volume,
            'IS' => $facts->number,
            'SE' => $this->section($data),
            'SP' => $first ?? $facts->pages,
            'EP' => $last,
            'C7' => $data->work->publication->article_number,
            'SN' => $data->metadata->issns(),
        ];
    }

    public function bibtex(CitationData $data): array
    {
        $facts = $data->metadata->facts();

        return ['article', [
            'journal' => $data->context,
            'volume' => $facts->volume,
            'number' => $facts->number,
            'pages' => $facts->pages,
            'eid' => $data->work->publication->article_number,
            'issn' => $data->metadata->issns()[0] ?? null,
        ]];
    }

    /** Its name, if readers see it. */
    private function section(CitationData $data): ?string
    {
        $section = $data->work->publication->section;

        return $section?->hide_title ? null : $section?->title->best();
    }
}

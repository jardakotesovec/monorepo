<?php

namespace CitationStyles\Ops;

use CitationStyles\CitationData;
use CitationStyles\KindOfWork;

/** A preprint on its server. Reference managers get it as an article, since the files have no word of their own for it. */
final class Preprint extends KindOfWork
{
    public function csl(CitationData $data): array
    {
        return [
            'type' => 'article',
            'container-title' => $data->context,
            'container-title-short' => $data->metadata->contextAbbreviation(),
            'section' => $this->section($data),
            'page' => $data->metadata->facts()->pages,
        ];
    }

    public function ris(CitationData $data): array
    {
        [$first, $last] = $data->metadata->work->pageRange() ?? [null, null];

        return [
            'TY' => 'JOUR',
            'JF' => $data->context,
            'JA' => $data->metadata->contextAbbreviation(),
            'SE' => $this->section($data),
            'SP' => $first ?? $data->metadata->facts()->pages,
            'EP' => $last,
        ];
    }

    public function bibtex(CitationData $data): array
    {
        return ['article', ['journal' => $data->context, 'pages' => $data->metadata->facts()->pages]];
    }

    /** Its name, if readers see it. */
    private function section(CitationData $data): ?string
    {
        $section = $data->work->publication->section;

        return $section?->hide_title ? null : $section?->title->best();
    }
}

<?php

namespace CitationStyles;

use Illuminate\Support\Str;

/** The formats that reference managers read. */
enum ReferenceFile: string
{
    case Ris = 'ris';
    case Bibtex = 'bibtex';

    public const array LABELS = [
        'ris' => 'plugins.generic.citationStyleLanguage.download.ris',
        'bibtex' => 'plugins.generic.citationStyleLanguage.download.bibtex',
    ];

    public function extension(): string
    {
        return $this === self::Ris ? 'ris' : 'bib';
    }

    public function type(): string
    {
        return $this === self::Ris ? 'application/x-research-info-systems' : 'application/x-bibtex';
    }

    public function write(CitationData $data): string
    {
        return $this === self::Ris ? $this->ris($data) : $this->bibtex($data);
    }

    /** @see https://en.wikipedia.org/wiki/RIS_(file_format) */
    private function ris(CitationData $data): string
    {
        [$first, $last] = $data->article->publication->pageRange() ?? [null, null];
        $name = fn (array $name) => implode(', ', $name);

        $lines = [
            ['TY', 'JOUR'],
            ...array_map(fn (array $author) => ['AU', $name($author)], $data->authors),
            ...array_map(fn (array $translator) => ['A4', $name($translator)], $data->translators),
            ['TI', $data->title],
            ['PY', $data->date?->format('Y')],
            ['DA', $data->date?->format('Y/m/d')],
            ['Y2', now()->format('Y/m/d')],
            ['JF', $data->journal],
            ['JA', $data->abbreviation],
            ['VL', $data->volume],
            ['IS', $data->issue],
            ['SE', $data->section],
            ['SP', $first ?? $data->pages],
            ['EP', $last],
            ['C7', $data->articleNumber],
            ['PP', $data->place],
            ...array_map(fn (string $language) => ['LA', $language], $data->languages),
            ...array_map(fn (string $issn) => ['SN', $issn], $data->issns),
            ...array_map(fn (string $keyword) => ['KW', $keyword], $data->keywords),
            ['DO', $data->doi],
            ['UR', $data->doi === null ? $data->url : "https://doi.org/$data->doi"],
            ['AB', $data->abstract],
        ];

        $text = '';

        foreach ($lines as [$tag, $value]) {
            $text .= filled($value) ? "$tag  - ".Str::squish($value)."\r\n" : '';
        }

        return "{$text}ER  - \r\n";
    }

    private function bibtex(CitationData $data): string
    {
        $names = fn (array $names) => implode(' and ', array_map(
            // Braces keep the name of an organization in one piece.
            fn (array $name) => isset($name['given']) ? "{$this->escape($name['family'])}, {$this->escape($name['given'])}" : "{{$this->escape($name['family'])}}",
            $names,
        ));
        $key = Str::slug($data->authors[0]['family'] ?? $data->title, '_').'_'.$data->date?->format('Y').'_'.$data->article->submission->id;

        $fields = [
            'title' => $this->escape($data->title),
            'author' => $names($data->authors),
            'translator' => $names($data->translators),
            'journal' => $this->escape($data->journal),
            // Where the publisher is.
            'address' => $this->escape($data->place),
            'volume' => $this->escape($data->volume),
            'number' => $this->escape($data->issue),
            'pages' => $this->escape(preg_replace('/\s*[\x{2010}-\x{2015}-]+\s*/u', '--', (string) $data->pages)),
            'eid' => $this->escape($data->articleNumber),
            'year' => $data->date?->format('Y'),
            'month' => $data->date === null ? null : strtolower($data->date->format('M')),
            'issn' => $data->issns[0] ?? null,
            'doi' => $data->doi,
            'url' => $data->url,
            'abstract' => $this->escape($data->abstract),
        ];

        $lines = [];

        foreach (array_filter($fields, filled(...)) as $field => $value) {
            // The names of months are words of the language.
            $lines[] = "  $field = ".($field === 'month' ? $value : "{{$value}}");
        }

        return '@article{'.$key.",\n".implode(",\n", $lines)."\n}\n";
    }

    private function escape(?string $text): string
    {
        return strtr(Str::squish((string) $text), [
            '\\' => '\textbackslash{}', '{' => '\{', '}' => '\}', '&' => '\&', '%' => '\%', '$' => '\$', '#' => '\#', '_' => '\_',
            '~' => '\textasciitilde{}', '^' => '\textasciicircum{}',
        ]);
    }
}

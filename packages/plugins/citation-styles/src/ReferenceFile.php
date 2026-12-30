<?php

namespace CitationStyles;

use Illuminate\Support\Str;
use Pkp\Core\Enums\ContributorRoleType;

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

    private function ris(CitationData $data): string
    {
        $kind = $data->kind->ris($data);

        $values = [
            // It has to be the first.
            'TY' => $kind['TY'],
            'AU' => $data->names(ContributorRoleType::Author),
            'A4' => $data->names(ContributorRoleType::Translator),
            'TI' => $data->title,
            'PY' => $data->date?->format('Y'),
            'DA' => $data->date?->format('Y/m/d'),
            'Y2' => now()->format('Y/m/d'),
            'PP' => $data->place,
            'LA' => $data->languages,
            'KW' => $data->keywords,
            'DO' => $data->doi,
            'UR' => $data->doi === null ? $data->url : "https://doi.org/$data->doi",
            'AB' => $data->abstract,
            ...$kind,
        ];

        $text = '';

        foreach ($values as $tag => $lines) {
            foreach (array_filter((array) $lines, filled(...)) as $line) {
                $text .= "$tag  - ".Str::squish(is_array($line) ? implode(', ', $line) : $line)."\r\n";
            }
        }

        return "{$text}ER  - \r\n";
    }

    private function bibtex(CitationData $data): string
    {
        [$type, $kind] = $data->kind->bibtex($data);

        $fields = [
            'title' => $data->title,
            'author' => $data->names(ContributorRoleType::Author),
            'translator' => $data->names(ContributorRoleType::Translator),
            ...$kind,
        ] + [
            // Where the publisher is.
            'address' => $data->place,
            'year' => $data->date?->format('Y'),
            'month' => $data->date === null ? null : strtolower($data->date->format('M')),
            'doi' => $data->doi,
            'url' => $data->url,
            'abstract' => $data->abstract,
        ];
        $fields['pages'] = preg_replace('/\s*[\x{2010}-\x{2015}-]+\s*/u', '--', $fields['pages'] ?? '');

        $lines = [];

        foreach (array_filter($fields, filled(...)) as $field => $value) {
            $lines[] = "  $field = ".match (true) {
                // The names of months are words of the language.
                $field === 'month' => $value,
                $field === 'doi', $field === 'url' => "{{$value}}",
                is_array($value) => "{{$this->names($value)}}",
                default => "{{$this->escape($value)}}",
            };
        }

        $key = Str::slug($data->names(ContributorRoleType::Author)[0]['family'] ?? $data->title, '_').'_'.$data->date?->format('Y').'_'.$data->work->submission->id;

        return "@$type{".$key.",\n".implode(",\n", $lines)."\n}\n";
    }

    /** @param list<array{family: string, given?: string}> $names */
    private function names(array $names): string
    {
        return implode(' and ', array_map(
            // Braces keep the name of an organization in one piece.
            fn (array $name) => isset($name['given']) ? "{$this->escape($name['family'])}, {$this->escape($name['given'])}" : "{{$this->escape($name['family'])}}",
            $names,
        ));
    }

    private function escape(string $text): string
    {
        return strtr(Str::squish($text), [
            '\\' => '\textbackslash{}', '{' => '\{', '}' => '\}', '&' => '\&', '%' => '\%', '$' => '\$', '#' => '\#', '_' => '\_',
            '~' => '\textasciitilde{}', '^' => '\textasciicircum{}',
        ]);
    }
}

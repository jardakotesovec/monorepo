<?php

namespace Pkp\Core\References;

use Pkp\Core\Enums\DataIdentifierType;

/**
 * Persistent identifiers in references. They are kept without the address of
 * their resolver: "10.1234/abc", not "https://doi.org/10.1234/abc".
 */
final readonly class Identifiers
{
    /** How each is written, first what can stand before it, then the identifier itself. */
    private const array PATTERNS = [
        // Old DOIs can have a part like <0130:DNF>. Any other < belongs to HTML.
        'doi' => ['doi:?\s*|https?://(?:dx\.|www\.)?doi\.org/|(?:dx\.)?doi\.org[:/]\s*', '10[.][0-9]{4,}(?:/|%2F)(?:[^\s"<>]|<(?:[a-z]?[0-9][\w-]*)?:[\w:-]*>)+'],
        'arxiv' => ['arxiv:?\s*|https?://arxiv\.org/(?:abs|pdf)/', '(?:\d+\.\d+|[a-z.-]+/\d+)(?:v\d+)?'],
        'handle' => ['(?:handle|hdl):?\s*|https?://hdl\.handle\.net/', '[0-9a-z]+(?:\.[0-9a-z]+)*/\S+'],
        'url' => ['', 'https?://[^\s/"<>]+\.[^\s"<>]{2,}'],
        'urn' => ['', 'urn:[a-z0-9][a-z0-9-]{1,31}:\S+'],
        'ark' => ['https?://n2t\.net/', 'ark:/?\d{5,}(?:/\S+)+'],
        'ecli' => ['https?://eur-lex\.europa\.eu/legal-content/redirect/\?urn=', 'ecli:[a-z]{2}:[a-z0-9.]+:\d{4}:[a-z0-9.]+'],
        'issn' => ['issn:?\s*|https?://portal\.issn\.org/resource/issn/', '\d{4}-\d{3}[\dx]'],
        'isbn' => ['isbn:?\s*', '(?:97[89]-?)?(?:\d-?){9}[\dx]'],
        'pmid' => ['(?:pmid|pubmed):?\s*|https?://pubmed\.ncbi\.nlm\.nih\.gov/', '\d+'],
        'pmcid' => ['pmcid:?\s*|https?://(?:www\.)?ncbi\.nlm\.nih\.gov/pmc/articles/', 'pmc\d+'],
        'uuid' => ['', '[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}'],
    ];

    /** @return array{doi: string|null, arxiv: string|null, handle: string|null, url: string|null, urn: string|null} what a reference as the author wrote it contains */
    public function in(string $reference): array
    {
        $found = [];

        foreach (['doi', 'arxiv', 'handle', 'url', 'urn'] as $kind) {
            [$prefix, $identifier] = self::PATTERNS[$kind];
            $found[$kind] = null;

            if (preg_match("~(?<!\w)(?:$prefix)($identifier)~iu", $reference, $match)) {
                $written = $this->withoutPunctuation($match[0]);
                $found[$kind] = $this->bare($kind, $written);
                // The address of a DOI is not one more identifier.
                $reference = str_replace($written, '', $reference);
            }
        }

        return $found;
    }

    /** The identifier of a dataset without its prefix, or null if it is none of this type. */
    public function ofData(DataIdentifierType $type, string $value): ?string
    {
        return match ($type) {
            DataIdentifierType::Accession => trim($value) ?: null,
            DataIdentifierType::Purl, DataIdentifierType::Uri => $this->bare('url', trim($value)),
            default => $this->bare(strtolower($type->name), trim($value)),
        };
    }

    /** @param 'doi'|'arxiv'|'handle'|'url'|'urn'|'ark'|'ecli'|'issn'|'isbn'|'pmid'|'pmcid'|'uuid' $kind */
    public function bare(string $kind, string $value): ?string
    {
        [$prefix, $identifier] = self::PATTERNS[$kind];

        if (! preg_match("~^(?:$prefix)?($identifier)$~iuD", $value, $match)) {
            return null;
        }

        // Links can be percent-encoded, and people copy only a part of them.
        return $kind === 'doi' && (str_starts_with(strtolower($value), 'http') || ! str_contains($match[1], '/')) ? rawurldecode($match[1]) : $match[1];
    }

    /** In a text a full stop, comma or bracket can follow. Identifiers can contain them, but hardly end with one. */
    private function withoutPunctuation(string $identifier): string
    {
        while (preg_match('/[.,;:\])]$/', $identifier, $match)) {
            $opening = [')' => '(', ']' => '['][$match[0]] ?? null;

            if ($opening !== null && substr_count($identifier, $match[0]) <= substr_count($identifier, $opening)) {
                break;
            }

            $identifier = substr($identifier, 0, -1);
        }

        return $identifier;
    }
}

<?php

namespace Crossref\Xml;

use Illuminate\Support\Collection;
use Pkp\Core\Enums\CitationSourceType;
use Pkp\Core\Enums\CitationType;
use Pkp\Core\Models\Citation;
use Pkp\Core\Support\Html;
use Pkp\Core\Xml\XmlBuilder;

/**
 * The reference list. Crossref finds the DOIs of references without one, and
 * takes a DOI that is given as it is, so others need the rest to check it.
 */
final readonly class ReferencesXml
{
    /** Longer numbers of volumes, issues and pages are refused. */
    private const int MAX_NUMBER = 32;

    public function __construct(private XmlBuilder $xml) {}

    /** @param Collection<int, Citation> $references */
    public function write(Collection $references): void
    {
        $references = $references->filter(fn (Citation $reference) => Html::text($reference->raw_citation) !== '');

        if ($references->isNotEmpty()) {
            $this->xml->group('citation_list', [], fn () => $references->each(
                // In its answer about matched references Crossref names them by this key.
                fn (Citation $reference) => $this->xml->group('citation', ['key' => $reference->id], fn () => $this->reference($reference)),
            ));
        }
    }

    private function reference(Citation $reference): void
    {
        $issn = strtoupper(trim((string) $reference->source_issn));
        $author = $reference->authors[0] ?? [];
        $sourceOrTitle = fn (CitationSourceType $source, CitationType $type) => match (true) {
            $reference->source_type === $source && filled($reference->source_name) => $reference->source_name,
            $reference->type === $type => $reference->title,
            default => null,
        };

        $this->xml
            ->leaf('issn', preg_match('/^\d{4}-?\d{3}[\dX]$/D', $issn) ? $issn : null)
            ->leaf('journal_title', $sourceOrTitle(CitationSourceType::Journal, CitationType::Journal))
            ->leaf('author', trim(($author['givenName'] ?? '').' '.($author['familyName'] ?? '')))
            ->leaf('volume', $this->number($reference->volume))
            ->leaf('issue', $this->number($reference->issue))
            ->leaf('first_page', $this->number($reference->first_page))
            ->leaf('cYear', $reference->publication_date?->format('Y'))
            ->leaf('doi', $reference->doi)
            ->leaf('series_title', $sourceOrTitle(CitationSourceType::BookSeries, CitationType::BookSeries))
            ->leaf('volume_title', in_array($reference->type, [CitationType::Book, CitationType::Monograph], true) ? $reference->title : null)
            ->leaf('article_title', $reference->type === CitationType::JournalArticle ? $reference->title : null)
            ->leaf('unstructured_citation', Html::text($reference->raw_citation));
    }

    private function number(?string $value): ?string
    {
        return mb_strlen((string) $value) <= self::MAX_NUMBER ? $value : null;
    }
}

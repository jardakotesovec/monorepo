<?php

namespace App\Jats;

use Pkp\Core\Enums\CitationSourceType;
use Pkp\Core\Enums\CitationType;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\XmlBuilder;

/** What comes after the text: where the data are, and the references. */
final readonly class Back
{
    public const array RELATIONS = ['citations', 'dataCitations'];

    /** Those that the DTD knows. The others are "other". */
    private const array IDENTIFIER_TYPES = ['accession', 'ark', 'arxiv', 'doi', 'handle', 'isbn', 'pmcid', 'pmid'];

    private HtmlContent $content;

    public function __construct(private XmlBuilder $xml, private WorkMetadata $metadata)
    {
        $this->content = new HtmlContent($xml);
    }

    public function write(): void
    {
        $article = $this->metadata->work;
        $statements = array_filter($article->data_availability->all(), fn (?string $html) => ! HtmlContent::isEmpty($html));
        $citations = $article->citations->reject(fn (Citation $citation) => HtmlContent::isEmpty($citation->raw_citation) && ! $citation->is_structured)->values();

        if ($statements === [] && $citations->isEmpty() && $article->dataCitations->isEmpty()) {
            return;
        }

        $this->xml->group('back', [], function () use ($article, $statements, $citations) {
            foreach ($statements as $locale => $statement) {
                $this->content->group('sec', $statement, ['sec-type' => 'data-availability', 'xml:lang' => Languages::toBcp47($locale)],
                    before: fn () => $this->xml->leaf('title', __('submission.dataAvailability', locale: $locale)));
            }

            if ($citations->isNotEmpty() || $article->dataCitations->isNotEmpty()) {
                $this->xml->group('ref-list', [], function () use ($article, $citations) {
                    $citations->each(fn (Citation $citation, int $index) => $this->xml->group('ref', ['id' => 'R'.($index + 1)], fn () => $this->citation($citation)));
                    $article->dataCitations->values()->each(fn (DataCitation $data, int $index) => $this->xml->group('ref', ['id' => 'D'.($index + 1)], fn () => $this->data($data)));
                });
            }
        });
    }

    private function citation(Citation $citation): void
    {
        $identifiers = array_filter(['doi' => $citation->doi, 'handle' => $citation->handle, 'arxiv' => $citation->arxiv, 'other' => $citation->urn]);

        if (! $citation->is_structured) {
            $this->content->line('mixed-citation', $citation->withLinks(), identifiers: $identifiers);

            return;
        }

        $this->xml->group('element-citation', ['publication-type' => $this->typeOf($citation)], function () use ($citation, $identifiers) {
            $this->authors($citation->authors);
            $this->xml->leaf('year', $citation->publication_date?->year);
            $this->titles($citation);

            foreach ($identifiers as $type => $identifier) {
                $this->xml->leaf('pub-id', $identifier, ['pub-id-type' => $type]);
            }

            $this->address($citation->url);
            $this->xml->leaf('fpage', $citation->first_page)->leaf('lpage', $citation->last_page)
                ->leaf('issue', $citation->issue)->leaf('volume', $citation->volume);
        });
    }

    private function titles(Citation $citation): void
    {
        $element = match ($citation->type) {
            CitationType::Book, CitationType::Monograph, CitationType::EditedBook, CitationType::BookSet, CitationType::BookTrack => 'source',
            CitationType::BookChapter, CitationType::BookPart, CitationType::BookSection => 'part-title',
            CitationType::Dataset => 'data-title',
            CitationType::JournalIssue => 'issue-title',
            // In most of the others the title is a part of something.
            default => filled($citation->source_name) ? 'article-title' : 'source',
        };

        $this->xml->leaf($element, $citation->title);

        if ($element !== 'source') {
            $this->xml->leaf('source', $citation->source_name);
        }
    }

    private function data(DataCitation $data): void
    {
        $this->xml->group('element-citation', ['publication-type' => 'data', 'specific-use' => $data->relationship_type?->value], function () use ($data) {
            $this->authors($data->authors);
            $type = strtolower((string) $data->identifier_type?->name);
            $this->xml->leaf('data-title', $data->title)
                ->leaf('year', $data->year, ['iso-8601-date' => $data->year])
                ->leaf('source', $data->repository)
                ->leaf('pub-id', $data->identifier, ['pub-id-type' => in_array($type, self::IDENTIFIER_TYPES, true) ? $type : 'other']);
            $this->address($data->url);
        });
    }

    /** @param list<array<string, string|null>> $authors */
    private function authors(array $authors): void
    {
        $named = array_filter($authors, fn (array $author) => filled($author['familyName'] ?? null) || filled($author['givenName'] ?? null));

        if ($named !== []) {
            $this->xml->group('person-group', ['person-group-type' => 'author'], fn () => array_map(fn (array $author) => $this->xml->group('name', [], fn () => $this->xml
                ->leaf('surname', $author['familyName'] ?? null)
                ->leaf('given-names', $author['givenName'] ?? null)), $named));
        }
    }

    private function address(?string $url): void
    {
        $this->xml->leaf('ext-link', $url, ['ext-link-type' => 'uri', 'xlink:href' => $url]);
    }

    /** In the words that JATS recommends. */
    private function typeOf(Citation $citation): ?string
    {
        return match ($citation->type) {
            CitationType::Book, CitationType::BookChapter, CitationType::BookPart, CitationType::BookSection, CitationType::BookSeries, CitationType::BookSet,
            CitationType::BookTrack, CitationType::EditedBook, CitationType::Monograph, CitationType::ReferenceBook => 'book',
            CitationType::Database, CitationType::Dataset, CitationType::SupplementaryMaterials => 'data',
            CitationType::Journal, CitationType::JournalArticle, CitationType::JournalIssue, CitationType::JournalVolume => 'journal',
            CitationType::PeerReview, CitationType::Review => 'review',
            CitationType::PostedContent, CitationType::Preprint => 'preprint',
            CitationType::Proceedings, CitationType::ProceedingsArticle, CitationType::ProceedingsSeries => 'conference',
            CitationType::Report, CitationType::ReportComponent, CitationType::ReportSeries => 'report',
            CitationType::Letter, CitationType::Standard, CitationType::Other => $citation->type->value,
            default => match ($citation->source_type) {
                CitationSourceType::BookSeries, CitationSourceType::EbookPlatform => 'book',
                CitationSourceType::Conference, CitationSourceType::Journal, CitationSourceType::Repository => $citation->source_type->value,
                default => $citation->type?->value,
            },
        };
    }
}

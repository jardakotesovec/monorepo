<?php

namespace PubMed;

use DateTimeInterface;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Xml\Markup;
use Pkp\Core\Xml\XmlBuilder;

/** One article in the format of PubMed. https://www.ncbi.nlm.nih.gov/books/NBK3828/ */
final readonly class ArticleXml
{
    public const array RELATIONS = [
        'submission.context', 'submission.funders', 'submission.decisions', 'issue', 'doi', 'termRows', 'citations', 'contributors.affiliations',
    ];

    /** Its own formatting. The rest is called like in HTML. */
    private const array FORMATS = ['em' => 'i', 'strong' => 'b'];

    /** Of the article. PubMed gets everything in one language. */
    public string $locale;

    private PublishedContext $journal;

    private WorkMetadata $metadata;

    /** @param string $nlmTitle abbreviation of the journal in the catalogue of the library, or empty */
    public function __construct(public Publication $article, private string $nlmTitle)
    {
        $this->locale = $article->submission->locale;
        $this->journal = PublishedContext::of($article, $article->submission->context);
        $this->metadata = new WorkMetadata($article);
    }

    /** @return list<string> what the format needs and people can add */
    public function problems(): array
    {
        return $this->journal->issn() === null ? [__('plugins.importexport.pubmed.error.noIssn')] : [];
    }

    public function write(XmlBuilder $xml): void
    {
        $xml->group('Article', [], function () use ($xml) {
            $article = $this->article;
            $language = Languages::toBibliographic($this->locale);
            $pages = $article->pageRange();

            $this->journal($xml);
            Markup::of($article->fullTitle($this->locale))->writeInline($xml, $language === 'eng' ? 'ArticleTitle' : 'VernacularTitle', self::FORMATS);
            $xml->leaf('FirstPage', $pages[0] ?? null)
                ->leaf('LastPage', $pages[1] ?? null)
                ->leaf('ELocationID', $article->article_number, ['EIdType' => 'pii'])
                ->leaf('ELocationID', $article->doi?->doi, ['EIdType' => 'doi'])
                ->leaf('Language', $language);

            if ($article->contributors->isNotEmpty()) {
                $xml->group('AuthorList', [], fn () => $article->contributors->each(fn (Contributor $author) => $this->author($xml, $author)));
            }

            if (filled($article->publisher_id)) {
                $xml->group('ArticleIdList', [], fn () => $xml->leaf('ArticleId', $article->publisher_id, ['IdType' => 'pii']));
            }

            $xml->group('History', [], function () use ($xml, $article) {
                $this->date($xml, $article->submission->date_submitted, 'received');
                $this->date($xml, $article->submission->decisions->where('decision', DecisionType::Accept)->min('date_decided'), 'accepted');
            });

            $xml->leaf('Abstract', $this->text($article->abstract->in($this->locale)))
                ->leaf('OtherAbstract', $this->text($article->plain_language_summary->in($this->locale)), ['Language' => $language, 'Type' => 'plain-language-summary'])
                ->leaf('CopyrightInformation', $this->copyright())
                ->leaf('CoiStatement', $this->competingInterests());
            $this->objects($xml);

            if ($article->citations->isNotEmpty()) {
                $xml->group('ReferenceList', [], fn () => $article->citations->each(fn (Citation $citation) => $xml
                    ->group('Reference', [], fn () => Markup::of($citation->raw_citation)->writeInline($xml, 'Citation', self::FORMATS))));
            }
        });
    }

    private function journal(XmlBuilder $xml): void
    {
        $xml->group('Journal', [], function () use ($xml) {
            $issue = $this->article->issue;
            // The element has to be there.
            $xml->group('PublisherName', [], fn () => $xml->text((string) $this->journal->publisher));
            $xml->leaf('JournalTitle', $this->nlmTitle ?: $this->journal->name())
                ->leaf('Issn', $this->journal->printIssn ?? $this->journal->onlineIssn)
                ->leaf('Volume', $issue?->shownVolume())
                ->leaf('Issue', $issue?->shownNumber());
            $this->date($xml, $this->article->date_published ?? $issue?->date_published, 'epublish');
        });
    }

    private function author(XmlBuilder $xml, Contributor $author): void
    {
        $xml->group('Author', [], function () use ($xml, $author) {
            if ($author->contributor_type === ContributorType::Person) {
                $family = $author->family_name->best($this->locale);
                $given = mb_ucfirst((string) $author->given_name->best($this->locale));

                // Who has one name only, has it as the last one.
                blank($family)
                    ? $xml->group('FirstName', ['EmptyYN' => 'Y'])->leaf('LastName', $given)
                    : $xml->leaf('FirstName', $given)->leaf('LastName', mb_ucfirst($family));
            } else {
                $xml->leaf('CollectiveName', $author->name($this->locale));
            }

            foreach ($author->affiliations as $affiliation) {
                /** @var Affiliation $affiliation */
                if (filled($name = $this->text($affiliation->displayName($this->locale)))) {
                    $xml->group('AffiliationInfo', [], fn () => $xml->leaf('Affiliation', $name)->leaf('Identifier', $affiliation->ror, ['Source' => 'ROR']));
                }
            }

            $xml->leaf('Identifier', $author->is_orcid_verified ? basename((string) $author->orcid) : null, ['Source' => 'ORCID']);
        });
    }

    private function date(XmlBuilder $xml, ?DateTimeInterface $date, string $status): void
    {
        if ($date !== null) {
            $xml->group('PubDate', ['PubStatus' => $status], fn () => $xml->leaf('Year', $date->format('Y'))->leaf('Month', $date->format('m'))->leaf('Day', $date->format('d')));
        }
    }

    private function copyright(): ?string
    {
        $holder = $this->article->copyright_holder->in($this->locale);

        return blank($holder) || blank($this->article->copyright_year)
            ? null
            : __('submission.copyrightStatement', ['copyrightHolder' => $holder, 'copyrightYear' => $this->article->copyright_year], $this->locale);
    }

    /** A line for everybody who has declared something. */
    private function competingInterests(): string
    {
        return $this->article->contributors
            ->map(fn (Contributor $author) => [$author->name($this->locale), $this->text($author->competing_interests->in($this->locale))])
            ->filter(fn (array $statement) => $statement[1] !== '')
            ->map(fn (array $statement) => implode(': ', $statement))
            ->implode("\n");
    }

    /** Keywords and grants. */
    private function objects(XmlBuilder $xml): void
    {
        $objects = array_map(fn (string $keyword) => ['keyword', ['value' => $keyword]], $this->metadata->terms('keywords')[$this->locale] ?? []);

        foreach ($this->article->submission->funders as $funder) {
            $name = $this->text($funder->displayName($this->locale));
            $numbers = array_filter(array_map(fn (array $grant) => trim((string) ($grant['grantNumber'] ?? '')), $funder->grants ?? []));

            // A funder without a number is there with its name alone.
            foreach ($name === '' ? [] : ($numbers ?: [null]) as $number) {
                $objects[] = ['grant', ['id' => $number, 'grantor' => $name]];
            }
        }

        if ($objects !== []) {
            $xml->group('ObjectList', [], fn () => array_map(fn (array $object) => $xml->group('Object', ['Type' => $object[0]], function () use ($xml, $object) {
                foreach ($object[1] as $name => $value) {
                    $xml->leaf('Param', $value, ['Name' => $name]);
                }
            }), $objects));
        }
    }

    private function text(?string $html): string
    {
        return WorkMetadata::plain($html);
    }
}

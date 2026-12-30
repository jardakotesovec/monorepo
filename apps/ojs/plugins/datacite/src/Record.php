<?php

namespace Datacite;

use App\Models\Issue;
use App\Models\IssueGalley;
use App\Queries\IssueContents;
use App\Queries\IssueSection;
use Closure;
use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\GenreCategory;
use Pkp\Core\Localization\Languages;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Support\Html;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\License;
use Pkp\Core\Xml\XmlBuilder;
use Pkp\Galleys\Galley;

/** What DataCite is told about one DOI, in version 4 of its schema. https://datacite-metadata-schema.readthedocs.io */
final readonly class Record
{
    private const string NAMESPACE = 'http://datacite.org/schema/kernel-4';

    /** DataCite's words for somebody who does not want to be named, and for a name that is missing. */
    private const string ANONYMOUS = ':unkn';

    private const string UNAVAILABLE = ':unav';

    private Journal $journal;

    private PublishedContext $identity;

    /** The language of the item. Texts in it come first. */
    private string $locale;

    private XmlBuilder $xml;

    private function __construct(private Item $item, private Account $account)
    {
        $this->journal = $item->journal;
        $this->identity = PublishedContext::of($item->published, $item->journal);
        $this->locale = $item->galley->locale ?? $item->article()->submission->locale ?? $item->journal->primary_locale;
        $this->xml = new XmlBuilder;
    }

    public static function of(Item $item, Account $account): string
    {
        return new self($item, $account)->write();
    }

    private function write(): string
    {
        [$article, $issue, $xml] = [$this->item->article(), $this->item->issue(), $this->xml];
        $published = $article->date_published ?? $issue?->date_published;

        $xml->group('resource', [
            'xmlns' => self::NAMESPACE,
            'xmlns:xsi' => 'http://www.w3.org/2001/XMLSchema-instance',
            'xsi:schemaLocation' => self::NAMESPACE.' http://schema.datacite.org/meta/kernel-4/metadata.xsd',
        ], function () use ($article, $issue, $xml, $published) {
            $xml->leaf('identifier', $this->account->doi($this->item->doi), ['identifierType' => 'DOI']);
            $this->creators($article);
            $this->titles($article, $issue);
            $xml->leaf('publisher', $this->text($this->identity->names));
            $xml->leaf('publicationYear', $published?->format('Y'));
            $this->list('subjects', $this->subjects($article), fn (string $subject) => $xml->leaf('subject', $subject));
            $this->contributors($article);
            $this->list('dates', $this->dates($article, $issue, $published), fn (string $date, string $type) => $xml->leaf('date', $date, ['dateType' => $type]));
            $xml->leaf('language', Languages::toBcp47($this->locale));
            $this->type($article);
            $this->ownIdentifiers($article, $issue);
            $this->list('relatedIdentifiers', $this->related($article), fn (array $related) => $xml->leaf('relatedIdentifier', $related[0], [
                'relatedIdentifierType' => $related[1], 'relationType' => $related[2],
            ]));
            $this->list('sizes', $this->sizes(), fn (string $size) => $xml->leaf('size', $size));
            $this->list('formats', array_filter([$this->item->galley?->mimetype()]), fn (string $format) => $xml->leaf('format', $format));

            if (filled($licence = $article === null ? $this->journal->license_url : $article->license_url)) {
                $xml->group('rightsList', [], fn () => $xml->leaf('rights', new License($licence)->mark() ?? $licence, ['rightsURI' => $licence]));
            }

            $this->list('descriptions', $this->descriptions($article, $issue), fn (string $text, string $type) => $xml->leaf('description', $text, ['descriptionType' => $type]));
            $this->container($article, $issue);
            $this->funding($article);
        });

        return $xml->toString();
    }

    private function creators(?Publication $article): void
    {
        $this->xml->group('creators', [], function () use ($article) {
            if ($article === null) {
                return $this->xml->group('creator', [], fn () => $this->xml->leaf('creatorName', $this->text($this->identity->names)));
            }

            $ofFile = $this->item->isSupplementary() ? $this->text($this->item->galley->submissionFile->creator) : '';

            if ($ofFile !== '') {
                return $this->xml->group('creator', [], fn () => $this->xml->leaf('creatorName', $ofFile));
            }

            $authors = $article->contributors->filter(fn (Contributor $contributor) => $contributor->roles->contains('contributor_role_identifier', ContributorRoleType::Author));

            return $authors->isEmpty()
                ? $this->xml->group('creator', [], fn () => $this->xml->leaf('creatorName', self::UNAVAILABLE))
                : $authors->each(fn (Contributor $author) => $this->xml->group('creator', [], fn () => $this->person($author, 'creatorName')));
        });
    }

    /** Whoever has another role than author, once for each kind that DataCite knows. */
    private function contributors(?Publication $article): void
    {
        $contributors = [];

        foreach ($article->contributors ?? [] as $contributor) {
            $kinds = $contributor->roles->pluck('contributor_role_identifier')
                ->reject(ContributorRoleType::Author)
                ->map(fn (ContributorRoleType $role) => match ($role) {
                    ContributorRoleType::Editor => 'Editor',
                    ContributorRoleType::Translator => 'Translator',
                    default => 'Other',
                })->unique();

            foreach ($kinds as $kind) {
                $contributors[] = [$contributor, $kind];
            }
        }

        $this->list('contributors', $contributors, fn (array $entry) => $this->xml
            ->group('contributor', ['contributorType' => $entry[1]], fn () => $this->person($entry[0], 'contributorName')));
    }

    private function person(Contributor $contributor, string $element): void
    {
        $names = new WorkMetadata($this->item->article())->names($contributor);
        $name = $names[$this->locale] ?? $names[$this->item->article()->submission->locale] ?? array_first($names) ?? self::UNAVAILABLE;
        $identifier = fn (?string $value, string $scheme, string $address) => $this->xml
            ->leaf('nameIdentifier', $value, ['schemeURI' => $address, 'nameIdentifierScheme' => $scheme]);

        match ($contributor->contributor_type) {
            ContributorType::Anonymous => $this->xml->leaf($element, self::ANONYMOUS),
            ContributorType::Organization => [
                $this->xml->leaf($element, $name, ['nameType' => 'Organizational']),
                $identifier($contributor->ror, 'ROR', 'https://ror.org/'),
            ],
            ContributorType::Person => [
                $this->xml->leaf($element, $name, ['nameType' => 'Personal']),
                $identifier($contributor->is_orcid_verified ? $contributor->orcid : null, 'ORCID', 'https://orcid.org/'),
            ],
        };

        if ($contributor->contributor_type !== ContributorType::Anonymous) {
            $contributor->affiliations->each(fn (Affiliation $affiliation) => $this->xml->leaf('affiliation', $affiliation->displayName($this->locale), $affiliation->ror === null ? [] : [
                'affiliationIdentifier' => $affiliation->ror, 'affiliationIdentifierScheme' => 'ROR', 'schemeURI' => 'https://ror.org',
            ]));
        }
    }

    private function titles(?Publication $article, ?Issue $issue): void
    {
        $titles = match (true) {
            $this->item->isSupplementary() => $this->item->galley->submissionFile->name->all(),
            $article !== null => new WorkMetadata($article)->titles(),
            default => $this->titlesOf($issue),
        };
        $titles = array_filter(array_map(Html::text(...), $titles), filled(...));
        $first = array_key_exists($this->locale, $titles) ? $this->locale : array_key_first($titles);

        $this->xml->group('titles', [], function () use ($titles, $first, $article, $issue) {
            $this->xml->leaf('title', $titles[$first] ?? self::UNAVAILABLE);

            foreach (array_diff_key($titles, [$first => true]) as $title) {
                $this->xml->leaf('title', $title, ['titleType' => 'TranslatedTitle']);
            }

            if ($article === null) {
                $this->xml->leaf('title', $issue->title->best($this->locale), ['titleType' => 'AlternativeTitle']);
            }
        });
    }

    /** @return array<string, string> e.g. "Physics Today, Vol. 1 No. 2 (2025)" */
    private function titlesOf(Issue $issue): array
    {
        $titles = [];

        foreach ($this->identity->names->all() as $locale => $name) {
            $titles[$locale] = blank($name) ? '' : e("$name, {$issue->identification($locale)}");
        }

        return $titles;
    }

    /** @return list<string> */
    private function subjects(?Publication $article): array
    {
        if ($this->item->isSupplementary()) {
            return array_filter([$this->text($this->item->galley->submissionFile->subject)]);
        }

        if ($article === null) {
            return [];
        }

        $metadata = new WorkMetadata($article);
        $terms = fn (string $vocabulary) => ($all = $metadata->terms($vocabulary))[$this->locale] ?? array_first($all) ?? [];

        return array_values(array_unique([...$terms('keywords'), ...$terms('subjects')]));
    }

    /** @return array<string, string> by their type */
    private function dates(?Publication $article, ?Issue $issue, ?DateTimeInterface $published): array
    {
        $file = $this->item->galley?->submissionFile;
        $created = $this->item->isSupplementary() ? $file->creation_date : null;
        $isDay = is_string($created) && preg_match('/^\d{4}(-\d\d(-\d\d)?)?$/D', $created);

        $dates = match (true) {
            $file !== null => ['Accepted' => $file->created_at, 'Updated' => $file->updated_at],
            $article !== null => [
                'Submitted' => $article->submission->date_submitted,
                // An article can go back to review, and it is still the first time that counts.
                'Accepted' => $article->submission->decisions->where('decision', DecisionType::Accept)->min('date_decided'),
                'Updated' => $article->last_modified,
            ],
            default => ['Updated' => $issue->last_modified],
        };

        return [
            ...$isDay ? ['Created' => $created] : [],
            ...array_map(fn (DateTimeInterface $date) => $date->format('Y-m-d'), array_filter([
                ...$dates, 'Issued' => $published, 'Available' => $issue?->open_access_date,
            ])),
        ];
    }

    private function type(?Publication $article): void
    {
        $file = $this->item->galley?->submissionFile;
        $isArticle = $file === null || ($file->genre?->category === GenreCategory::Document && ! $file->genre->supplementary && ! $file->genre->dependent);

        [$general, $type] = match (true) {
            $article === null => ['Text', 'Journal Issue'],
            $isArticle => ['JournalArticle', null],
            default => ['Dataset', null],
        };

        $this->xml->group('resourceType', ['resourceTypeGeneral' => $general], $type === null ? null : fn () => $this->xml->text($type));
    }

    private function ownIdentifiers(?Publication $article, ?Issue $issue): void
    {
        $id = implode('-', array_filter([$this->journal->id, $issue?->id, $article?->submission_id, $this->item->galley === null ? null : "g{$this->item->galley->id}"]));

        $this->xml->group('alternateIdentifiers', [], function () use ($id, $article) {
            $this->xml->leaf('alternateIdentifier', $id, ['alternateIdentifierType' => 'publisherId']);

            if ($article === null) {
                $this->xml
                    ->leaf('alternateIdentifier', $this->identity->onlineIssn, ['alternateIdentifierType' => 'EISSN'])
                    ->leaf('alternateIdentifier', $this->identity->printIssn, ['alternateIdentifierType' => 'ISSN']);
            }
        });
    }

    /** @return list<array{string, string, string}> identifier, its type and the relation */
    private function related(?Publication $article): array
    {
        $dois = fn (iterable $models, string $relation) => collect($models)
            ->map(fn (Publication|Issue|Galley|null $model) => $model?->doi === null ? null : [$this->account->doi($model->doi), 'DOI', $relation])
            ->filter()->values()->all();

        return match (true) {
            $article === null => $dois($this->articlesOf($this->item->issue()), 'HasPart'),
            $this->item->galley !== null => $dois([$article], 'IsPartOf'),
            default => [
                ...$dois([$article->issue], 'IsPartOf'),
                ...$dois($article->galleys, 'HasPart'),
                ...$dois($this->item->earlier, 'IsNewVersionOf'),
                ...$article->dataCitations->map($this->data(...))->filter()->values()->all(),
            ],
        };
    }

    /** @return array{string, string, string}|null */
    private function data(DataCitation $citation): ?array
    {
        $type = match ($citation->identifier_type) {
            DataIdentifierType::Doi => 'DOI',
            DataIdentifierType::Purl => 'PURL',
            DataIdentifierType::Ark => 'ARK',
            DataIdentifierType::Arxiv => 'arXiv',
            DataIdentifierType::Handle => 'Handle',
            DataIdentifierType::Issn => 'ISSN',
            DataIdentifierType::Isbn => 'ISBN',
            DataIdentifierType::Pmid => 'PMID',
            DataIdentifierType::Uri => 'URL',
            default => null,
        };
        [$identifier, $type] = $type !== null && filled($citation->identifier) ? [$citation->identifier, $type] : [$citation->url, 'URL'];

        // As JATS4R recommends, https://jats4r.niso.org/data-citations
        return blank($identifier) ? null : [$identifier, $type, $citation->relationship_type === DataRelationship::Generated ? 'IsSupplementedBy' : 'References'];
    }

    /** @return list<string> */
    private function sizes(): array
    {
        if ($this->item->published instanceof Issue) {
            return $this->item->published->galleys->map(fn (IssueGalley $galley) => $galley->file === null ? null : Number::fileSize($galley->file->file_size))->filter()->values()->all();
        }

        $path = $this->item->galley?->submissionFile?->file?->path;

        return $path !== null && Storage::disk('local')->exists($path) ? [Number::fileSize(Storage::disk('local')->size($path))] : [];
    }

    /** @return array<string, string> by their type */
    private function descriptions(?Publication $article, ?Issue $issue): array
    {
        return array_filter(match (true) {
            $this->item->isSupplementary() => ['Other' => $this->text($this->item->galley->submissionFile->description)],
            $this->item->galley !== null => [],
            $article !== null => ['Abstract' => $this->text($article->abstract)],
            default => ['Other' => $this->text($issue->description), 'TableOfContents' => $this->contents($issue)],
        });
    }

    /** A line for each article, e.g. "On Quarks...12-19". */
    private function contents(Issue $issue): string
    {
        return $this->articlesOf($issue)
            ->map(fn (Publication $article) => Html::text($article->fullTitle($this->locale)).(filled($article->pages) ? "...$article->pages" : ''))
            ->implode("\n");
    }

    /** @return Collection<int, Publication> */
    private function articlesOf(Issue $issue): Collection
    {
        return app(IssueContents::class)->of($issue, scheduled: false, with: ['doi'])->flatMap(fn (IssueSection $section) => $section->articles);
    }

    /** The journal and the place in it. */
    private function container(?Publication $article, ?Issue $issue): void
    {
        if ($article === null) {
            return;
        }

        [$identifier, $type] = match (true) {
            $this->identity->onlineIssn !== null => [$this->identity->onlineIssn, 'EISSN'],
            $this->identity->printIssn !== null => [$this->identity->printIssn, 'ISSN'],
            default => [$this->account->address(url()->forAnyLanguage(fn () => url($this->journal->path))), 'URL'],
        };
        [$first, $last] = $article->pageRange() ?? [null, null];
        $hasPages = ctype_alnum((string) $first) && ctype_alnum((string) $last);

        $this->xml->group('relatedItems', [], fn () => $this->xml->group('relatedItem', ['relationType' => 'IsPublishedIn', 'relatedItemType' => 'Journal'], fn () => $this->xml
            ->leaf('relatedItemIdentifier', $identifier, ['relatedItemIdentifierType' => $type])
            ->group('titles', [], fn () => $this->xml->leaf('title', $this->text($this->identity->names)))
            ->leaf('volume', $issue?->shownVolume())
            ->leaf('issue', $issue?->shownNumber() ?: ($issue === null ? null : $issue->identification($this->locale)))
            ->leaf('number', $article->article_number, ['numberType' => 'Article'])
            ->leaf('firstPage', $hasPages ? $first : null)
            ->leaf('lastPage', $hasPages && $last !== $first ? $last : null)));
    }

    private function funding(?Publication $article): void
    {
        $entries = [];

        foreach ($article?->submission->funders ?? [] as $funder) {
            $name = $funder->displayName($this->locale);

            foreach ($name === '' ? [] : ($funder->grants ?: [[]]) as $grant) {
                $entries[] = [$name, $funder->ror, $grant['grantNumber'] ?? null, $grant['grantDoi'] ?? null, $grant['grantName'] ?? null];
            }
        }

        $this->list('fundingReferences', $entries, fn (array $entry) => $this->xml->group('fundingReference', [], function () use ($entry) {
            [$name, $ror, $number, $doi, $title] = $entry;
            $this->xml->leaf('funderName', $name)->leaf('funderIdentifier', $ror, ['funderIdentifierType' => 'ROR']);

            if (filled($number) || filled($doi)) {
                $this->xml->group('awardNumber', ['awardURI' => filled($doi) ? "https://doi.org/$doi" : null], fn () => $this->xml->text((string) $number));
            }

            $this->xml->leaf('awardTitle', $title);
        }));
    }

    /**
     * An element that would be empty is left out.
     *
     * @template TKey of array-key
     * @template TValue
     *
     * @param  array<TKey, TValue>  $entries
     * @param  Closure(TValue, TKey): mixed  $write
     */
    private function list(string $element, array $entries, Closure $write): void
    {
        if ($entries !== []) {
            $this->xml->group($element, [], fn () => array_map($write, $entries, array_keys($entries)));
        }
    }

    private function text(Localized $value): string
    {
        return Html::text($value->best($this->locale));
    }
}

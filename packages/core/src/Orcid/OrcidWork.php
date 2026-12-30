<?php

namespace Pkp\Core\Orcid;

use Locale;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkDescription;
use Pkp\Core\Publications\WorkFacts;
use Pkp\Core\Support\Html;

/** What was published as a work on an ORCID record, in the JSON of version 3.0. Load relations() before. */
final readonly class OrcidWork
{
    /** Longer texts are refused. */
    private const int MAX_TITLE = 1000;

    private const int MAX_DESCRIPTION = 5000;

    private WorkDescription $work;

    public function __construct(private Publication $publication, private WorkFacts $facts, private PublicIdentifiers $identifiers)
    {
        $this->work = $facts->of($publication);
    }

    /** @return list<string> */
    public static function relations(WorkFacts $facts): array
    {
        return ['submission.context', 'contributors.roles', 'doi', ...$facts->relations()];
    }

    /** @return array<string, mixed> */
    public function entry(): array
    {
        $publication = $this->publication;
        $locale = $publication->submission->locale;
        $subtitle = $this->text($publication->subtitle->in($locale));
        $abstract = $this->text($publication->abstract->in($locale));
        $address = $publication->addressForDoi();

        return array_filter([
            'title' => array_filter([
                'title' => ['value' => mb_substr($this->title($locale), 0, self::MAX_TITLE)],
                'subtitle' => $subtitle === '' ? null : ['value' => mb_substr($subtitle, 0, self::MAX_TITLE)],
                'translated-title' => self::translation(array_map($this->text(...), $publication->title->all()), $locale),
            ]),
            // The name is that of the field: a preprint has its server here.
            'journal-title' => ['value' => $this->work->container],
            'short-description' => $abstract === '' ? null : mb_strimwidth($abstract, 0, self::MAX_DESCRIPTION, '…'),
            'citation' => ['citation-type' => 'bibtex', 'citation-value' => $this->bibtex($address)],
            'type' => $this->facts->orcidType(),
            'publication-date' => $publication->date_published === null ? null : [
                'year' => ['value' => $publication->date_published->format('Y')],
                'month' => ['value' => $publication->date_published->format('m')],
                'day' => ['value' => $publication->date_published->format('d')],
            ],
            'external-ids' => ['external-id' => $this->externalIds($address)],
            'url' => ['value' => $address],
            'contributors' => ['contributor' => $publication->contributors->values()->map($this->contributor(...))->all()],
            'language-code' => Locale::getPrimaryLanguage($locale) ?: null,
        ]);
    }

    /**
     * A record has room for one title in another language.
     *
     * @param  array<string, string>  $titles
     * @return array{value: string, language-code: string}|null
     */
    public static function translation(array $titles, string $own): ?array
    {
        foreach ($titles as $locale => $title) {
            if ($locale !== $own && $title !== '' && ($language = Locale::getPrimaryLanguage($locale))) {
                return ['value' => mb_substr($title, 0, self::MAX_TITLE), 'language-code' => $language];
            }
        }

        return null;
    }

    /** @return array<string, mixed> */
    public static function doi(Doi $doi, string $relationship): array
    {
        return [
            'external-id-type' => 'doi',
            'external-id-value' => $doi->doi,
            'external-id-url' => ['value' => $doi->url()],
            'external-id-relationship' => $relationship,
        ];
    }

    private function title(string $locale): string
    {
        return $this->text($this->publication->title->in($locale) ?? $this->publication->title->best());
    }

    private function text(?string $html): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', Html::text((string) $html)));
    }

    /** @return list<array<string, mixed>> */
    private function externalIds(string $address): array
    {
        $publication = $this->publication;
        $ids = [];

        foreach (array_filter(['self' => $publication, 'part-of' => $this->work->part]) as $relationship => $item) {
            /** @var Doi|null $doi */
            $doi = $item->getRelationValue('doi');

            if ($publication->submission->context->enable_dois && $doi !== null) {
                $ids[] = self::doi($doi, $relationship);
            }

            array_push($ids, ...$this->otherIds($item, $relationship));
        }

        if (! in_array('self', array_column($ids, 'external-id-relationship'), true)) {
            $ids[] = ['external-id-type' => 'uri', 'external-id-value' => $address, 'external-id-url' => ['value' => $address], 'external-id-relationship' => 'self'];
        }

        $issn = PublishedContext::of($publication, $publication->submission->context)->onlineIssn;

        return $issn === null
            ? $ids
            : [...$ids, ['external-id-type' => 'issn', 'external-id-value' => $issn, 'external-id-relationship' => 'part-of']];
    }

    /** @return list<array<string, mixed>> */
    private function otherIds(Model $item, string $relationship): array
    {
        $ids = [];

        foreach ($this->identifiers->of($item, $this->publication->submission->context) as $identifier) {
            // ORCID has a list of the types that it knows.
            if (str_starts_with(strtolower($identifier->value), 'urn:')) {
                $ids[] = array_filter([
                    'external-id-type' => 'urn',
                    'external-id-value' => $identifier->value,
                    'external-id-url' => $identifier->url === null ? null : ['value' => $identifier->url],
                    'external-id-relationship' => $relationship,
                ]);
            }
        }

        return $ids;
    }

    /** @return array<string, mixed> */
    private function contributor(Contributor $contributor, int $position): array
    {
        $role = $contributor->roles
            ->map(fn (ContributorRole $role) => match ($role->contributor_role_identifier) {
                ContributorRoleType::Author => 'author',
                ContributorRoleType::Editor => 'editor',
                ContributorRoleType::Chair, ContributorRoleType::Translator => 'chair-or-translator',
                default => null,
            })
            ->filter()->first();

        return array_filter([
            'contributor-orcid' => $contributor->hasVerifiedOrcid() ? [
                'uri' => $contributor->orcid, 'path' => basename($contributor->orcid), 'host' => (string) parse_url($contributor->orcid, PHP_URL_HOST),
            ] : null,
            'credit-name' => ['value' => $contributor->name($this->publication->submission->locale)],
            'contributor-attributes' => array_filter(['contributor-sequence' => $position === 0 ? 'first' : 'additional', 'contributor-role' => $role]),
        ]);
    }

    private function bibtex(string $address): string
    {
        $publication = $this->publication;
        $pages = $publication->pageRange();
        // Signs with a meaning in BibTeX.
        $escape = fn (?string $text) => (string) preg_replace('/([&%$#_])/', '\\\\$1', strtr((string) $text, ['{' => '', '}' => '', '\\' => '']));

        $fields = array_filter([
            'title' => $escape($this->title($publication->submission->locale)),
            'author' => $publication->contributors->map(fn (Contributor $contributor) => $escape($contributor->name($publication->submission->locale)))->implode(' and '),
            'journal' => $escape($this->work->container),
            'volume' => $escape($this->work->volume),
            'number' => $escape($this->work->number),
            'pages' => $pages === null ? '' : $escape(implode('--', array_unique($pages))),
            'year' => (string) $publication->date_published?->format('Y'),
            'DOI' => $publication->doi->doi ?? '',
            'url' => $address,
        ], filled(...));

        $lines = array_map(fn (string $name, string $value) => "  $name={{$value}}", array_keys($fields), $fields);

        return "@article{article_$publication->submission_id,\n".implode(",\n", $lines)."\n}";
    }
}

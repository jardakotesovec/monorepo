<?php

namespace CitationStyles;

use App\Enums\ContributorRoleType;
use App\Enums\ContributorType;
use App\Models\Contributor;
use App\Oai\ArticleMetadata;
use App\Queries\ArticlePage;
use DateTimeInterface;
use Illuminate\Support\Collection;

/** What a citation is made of, as plain text in the language of the reader. */
final readonly class CitationData
{
    public string $title;

    public string $journal;

    public ?string $abbreviation;

    /** @var list<array{family: string, given?: string}> */
    public array $authors;

    /** @var list<array{family: string, given?: string}> */
    public array $translators;

    public ?string $volume;

    public ?string $issue;

    public ?string $section;

    public ?string $pages;

    public ?string $articleNumber;

    public ?DateTimeInterface $date;

    public ?DateTimeInterface $firstDate;

    public ?string $doi;

    public string $url;

    public string $abstract;

    /** @var list<string> */
    public array $keywords;

    /** @var list<string> */
    public array $issns;

    /** @var list<string> */
    public array $languages;

    /** @param string|null $place where the journal is published */
    public function __construct(public ArticlePage $article, public ?string $place)
    {
        $publication = $article->publication;
        $metadata = new ArticleMetadata($publication);
        $locale = app()->getLocale();
        $issue = $article->issue;

        $this->title = $metadata::plain($publication->fullTitle());
        $this->journal = $metadata->journalNames()[$locale] ?? $metadata->journalName();
        $this->abbreviation = $metadata->journalAbbreviation();
        $this->authors = $this->names($publication->contributors, ContributorRoleType::Author);
        $this->translators = $this->names($publication->contributors, ContributorRoleType::Translator);
        $this->volume = ($volume = $issue?->shownVolume()) === null ? null : (string) $volume;
        $this->issue = $issue?->shownNumber();
        $this->section = $publication->section?->hide_title ? null : $publication->section?->title->best();
        $this->pages = $publication->pages;
        $this->articleNumber = $publication->article_number;
        $this->date = $publication->date_published ?? $issue?->date_published;
        $this->firstDate = $article->firstPublished;
        $this->doi = $article->doi?->doi;
        // The article has one address, whichever version is cited: its title and date say which.
        $this->url = app('url')->forAnyLanguage(fn () => ($article->submission->currentPublication ?? $publication)->url());
        $this->abstract = (string) preg_replace('/\s+/u', ' ', $metadata::plain($publication->abstract->best()));
        $this->keywords = $metadata->terms('keywords')[$locale] ?? $metadata->terms('keywords')[$metadata->locale] ?? [];
        $this->issns = $metadata->issns();
        $this->languages = $article->galleys->toBase()->pluck('locale')->push($metadata->locale)->filter()->unique()->sort()->values()->all();
    }

    /**
     * Nameless authors are named only beside others: with nobody else a citation begins with the title.
     *
     * @param  Collection<int, Contributor>  $contributors
     * @return list<array{family: string, given?: string}>
     */
    private function names(Collection $contributors, ContributorRoleType $role): array
    {
        if ($contributors->every(fn (Contributor $contributor) => $contributor->contributor_type === ContributorType::Anonymous)) {
            return [];
        }

        return $contributors
            ->filter(fn (Contributor $contributor) => $contributor->roles->contains('contributor_role_identifier', $role))
            ->map(function (Contributor $contributor) {
                $family = $contributor->contributor_type === ContributorType::Person ? $contributor->family_name->best() : null;

                return blank($family)
                    ? ['family' => $contributor->name()]
                    : array_filter(['family' => $family, 'given' => (string) $contributor->given_name->best()], filled(...));
            })
            ->values()
            ->all();
    }
}

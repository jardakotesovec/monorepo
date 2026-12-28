<?php

namespace App\Oai;

use App\Enums\ContributorType;
use App\Enums\PublishingMode;
use App\Journal\PublishedJournal;
use App\Models\Contributor;
use App\Models\Galley;
use App\Models\Publication;
use App\Support\Html;
use App\Support\Localized;
use App\Support\Term;
use App\Xml\XmlBuilder;
use Illuminate\Support\Collection;

/** What every format tells about an article, as plain text. Texts in several languages are keyed by language. */
final readonly class ArticleMetadata
{
    /** What it reads. */
    public const array RELATIONS = [
        'submission.publications.doi', 'issue.doi', 'doi', 'termRows', 'contributors.affiliations', 'galleys.doi', 'galleys.submissionFile.file',
    ];

    /** Of the article. */
    public string $locale;

    private PublishedJournal $journal;

    public function __construct(public Publication $article)
    {
        $this->locale = $article->submission->locale;
        $this->journal = PublishedJournal::of($article, $article->submission->journal);
    }

    /** @return array<string, string> */
    public function titles(): array
    {
        $locales = array_keys($this->texts($this->article->title));

        return array_map(self::plain(...), array_combine($locales, array_map($this->article->fullTitle(...), $locales)));
    }

    /** @return array<string, string> */
    public function abstracts(): array
    {
        return $this->texts($this->article->abstract);
    }

    /** @return array<string, string> family name first, as catalogues sort them */
    public function names(Contributor $contributor): array
    {
        return match ($contributor->contributor_type) {
            ContributorType::Person => $this->personalNames($contributor),
            ContributorType::Organization => $this->texts($contributor->organization_name),
            ContributorType::Anonymous => [$this->locale => $contributor->name($this->locale)],
        };
    }

    /**
     * @param  'keywords'|'subjects'|'disciplines'|'supporting_agencies'  $vocabulary
     * @return array<string, list<string>>
     */
    public function terms(string $vocabulary): array
    {
        return array_map(
            fn (array $terms) => array_map(fn (Term $term) => self::plain($term->name), array_values($terms)),
            $this->article->getAttribute($vocabulary)->all(),
        );
    }

    /** @return array<string, string> of the journal at the time of publication */
    public function journalNames(): array
    {
        return $this->texts($this->journal->names);
    }

    public function journalName(): string
    {
        $names = $this->journalNames();

        return $names[$this->locale] ?? $names[$this->journal->locale] ?? array_first($names) ?? '';
    }

    public function journalAbbreviation(): ?string
    {
        $journal = $this->article->submission->journal;

        return $this->article->journal_abbreviation->best($this->article->journal_primary_locale)
            ?: $journal->abbreviation->best($journal->primary_locale);
    }

    /** @return array<string, string> the institution, or without one the journal */
    public function publishers(): array
    {
        return $this->journal->publisher === null
            ? $this->journalNames()
            : [$this->article->submission->journal->primary_locale => self::plain($this->journal->publisher)];
    }

    /** @return list<string> online first */
    public function issns(): array
    {
        return array_values(array_filter([$this->journal->onlineIssn, $this->journal->printIssn]));
    }

    /** E.g. "Vol. 1 No. 2 (2025)". */
    public function issue(?string $locale = null): ?string
    {
        return $this->article->issue?->identification($locale ?? $this->locale);
    }

    public function pages(): ?string
    {
        return $this->article->pages ?: $this->article->article_number ?: null;
    }

    /** @return array<string, string> what the section calls its articles */
    public function types(): array
    {
        $section = $this->article->section;

        return $this->texts($section->identify_type) ?: ($section->meta_reviewed ? [$this->locale => __('metadata.pkp.peerReviewed', locale: $this->locale)] : []);
    }

    /** @return string|null null if the journal does not publish here */
    public function address(): ?string
    {
        return OaiRecord::isCurrent($this->article) ? $this->page() : $this->page("version/{$this->article->id}");
    }

    public function galleyAddress(Galley $galley): ?string
    {
        $address = $this->address();

        return $address === null ? null : "$address/".($galley->url_path ?: $galley->id);
    }

    /** @return Collection<int, non-falsy-string> MIME types */
    public function formats(): Collection
    {
        return $this->article->galleys->toBase()->map(fn (Galley $galley) => $galley->mimetype())->filter()->unique()->values();
    }

    public function copyright(): ?string
    {
        $holder = $this->article->copyright_holder->best($this->locale);

        return blank($holder) || blank($this->article->copyright_year) ? null : __('submission.copyrightStatement', [
            'copyrightHolder' => $holder, 'copyrightYear' => $this->article->copyright_year,
        ], $this->locale);
    }

    /** The last published version before this one, a major one earlier. */
    public function predecessor(): ?Publication
    {
        return $this->article->submission->publications
            ->filter(fn (Publication $version) => $version->isPublished() && $this->majorOrder($version) < $this->majorOrder($this->article))
            ->sortBy(fn (Publication $version) => $version->versionRank())
            ->last();
    }

    /** DOI of the earlier version if it has its own, its address otherwise. */
    public function addressOf(Publication $predecessor): ?string
    {
        return $this->hasOwnDoi($predecessor) ? $predecessor->doi->url() : $this->page("version/$predecessor->id");
    }

    public function hasOwnDoi(Publication $predecessor): bool
    {
        return $this->article->submission->journal->doi_versioning
            && $predecessor->doi !== null
            && $predecessor->doi->doi !== $this->article->doi?->doi;
    }

    /** Without markup and signs that XML does not allow. */
    public static function plain(?string $html): string
    {
        return trim(XmlBuilder::clean(Html::text($html)));
    }

    /** @return array<string, string> without empty ones */
    public function texts(Localized $values): array
    {
        return array_filter(array_map(self::plain(...), $values->all()), filled(...));
    }

    /** @return array<string, string> */
    private function personalNames(Contributor $person): array
    {
        $family = $this->texts($person->family_name);
        $names = $this->texts($person->given_name);

        foreach ($names as $locale => $given) {
            $names[$locale] = isset($family[$locale]) ? "$family[$locale], $given" : $given;
        }

        return $names;
    }

    /** @return array{int, int} */
    private function majorOrder(Publication $version): array
    {
        return array_slice($version->versionRank(), 0, 2);
    }

    private function page(string $path = ''): ?string
    {
        $submission = $this->article->submission;

        if ($submission->journal->publishing_mode === PublishingMode::None) {
            return null;
        }

        $current = $submission->publications->find($submission->current_publication_id);

        return url(rtrim("{$submission->journal->path}/article/view/".($current?->url_path ?: $submission->id)."/$path", '/'));
    }
}

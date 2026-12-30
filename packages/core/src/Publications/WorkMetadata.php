<?php

namespace Pkp\Core\Publications;

use Illuminate\Support\Collection;
use Pkp\Core\Context\PublishedContext;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\Html;
use Pkp\Core\Support\Localized;
use Pkp\Core\Support\Term;
use Pkp\Core\Xml\XmlBuilder;

/** What every format tells about a work, as plain text. Texts in several languages are keyed by language. */
final readonly class WorkMetadata
{
    /** Of the work. */
    public string $locale;

    private PublishedContext $context;

    public function __construct(public Publication $work)
    {
        $this->locale = $work->submission->locale;
        $this->context = PublishedContext::of($work, $work->submission->context);
    }

    /** @return list<string> what it reads. Load these before asking for more than one */
    public static function relations(): array
    {
        return [...app(WorkFacts::class)->relations(), ...app(WorkFiles::class)->relations(), 'submission.publications.doi', 'doi', 'termRows', 'contributors.affiliations'];
    }

    /** What works of this kind have. */
    public function facts(): WorkDescription
    {
        return once(fn () => app(WorkFacts::class)->of($this->work));
    }

    /** @return list<WorkFile> */
    public function files(): array
    {
        return once(fn () => app(WorkFiles::class)->of($this->work));
    }

    /** @return array<string, string> */
    public function titles(): array
    {
        $locales = array_keys($this->texts($this->work->title));

        return array_map(self::plain(...), array_combine($locales, array_map($this->work->fullTitle(...), $locales)));
    }

    /** @return array<string, string> */
    public function abstracts(): array
    {
        return $this->texts($this->work->abstract);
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
            $this->work->getAttribute($vocabulary)->all(),
        );
    }

    /** @return array<string, string> of the context at the time of publication */
    public function contextNames(): array
    {
        return $this->texts($this->context->names);
    }

    public function contextName(): string
    {
        $names = $this->contextNames();

        return $names[$this->locale] ?? $names[$this->context->locale] ?? array_first($names) ?? '';
    }

    public function contextAbbreviation(): ?string
    {
        $context = $this->work->submission->context;

        return $this->work->journal_abbreviation->best($this->work->journal_primary_locale)
            ?: $context->abbreviation->best($context->primary_locale);
    }

    /** @return array<string, string> the institution, or without one the context */
    public function publishers(): array
    {
        return $this->context->publisher === null
            ? $this->contextNames()
            : [$this->work->submission->context->primary_locale => self::plain($this->context->publisher)];
    }

    /** @return list<string> online first */
    public function issns(): array
    {
        return $this->context->issns();
    }

    /**
     * @param  string  $part  of what belongs to the work, the end of its address
     * @return string|null null if the context does not publish here
     */
    public function address(string $part = ''): ?string
    {
        $isCurrent = $this->work->submission->current_publication_id === $this->work->id;

        return $this->page(($isCurrent ? '' : "version/{$this->work->id}/").$part);
    }

    /** @return Collection<int, string> MIME types */
    public function formats(): Collection
    {
        return collect($this->files())->map(fn (WorkFile $file) => $file->file->file->mimetype)->unique()->values();
    }

    public function copyright(): ?string
    {
        $holder = $this->work->copyright_holder->best($this->locale);

        return blank($holder) || blank($this->work->copyright_year) ? null : __('submission.copyrightStatement', [
            'copyrightHolder' => $holder, 'copyrightYear' => $this->work->copyright_year,
        ], $this->locale);
    }

    /** The last published version before this one, a major one earlier. */
    public function predecessor(): ?Publication
    {
        return $this->work->submission->publications
            ->filter(fn (Publication $version) => $version->isPublished() && $this->majorOrder($version) < $this->majorOrder($this->work))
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
        return $this->work->submission->context->doi_versioning
            && $predecessor->doi !== null
            && $predecessor->doi->doi !== $this->work->doi?->doi;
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
        $submission = $this->work->submission;

        if ($submission->context->publishing_mode === PublishingMode::None) {
            return null;
        }

        $current = $submission->publications->find($submission->current_publication_id) ?? $this->work;

        return rtrim($current->url()."/$path", '/');
    }
}

<?php

namespace CitationStyles;

use DateTimeInterface;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Publications\WorkFile;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Core\Queries\WorkPage;

/** What a citation of any work is made of, as plain text in the language of the reader. */
final readonly class CitationData
{
    public WorkMetadata $metadata;

    public string $title;

    /** Who published it, by the name of that day. */
    public string $context;

    public ?DateTimeInterface $date;

    public ?DateTimeInterface $firstDate;

    public ?string $doi;

    public string $url;

    public string $abstract;

    /** @var list<string> */
    public array $keywords;

    /** @var list<string> */
    public array $languages;

    public WorkPage $work;

    public KindOfWork $kind;

    /** @param string|null $place where the context is */
    public function __construct(private Cited $cited, public ?string $place)
    {
        $metadata = new WorkMetadata($cited->work->publication);
        $locale = app()->getLocale();

        $this->work = $cited->work;
        $this->kind = $cited->kind;
        $this->metadata = $metadata;
        $this->title = $metadata::plain($cited->title);
        $this->context = $metadata->contextNames()[$locale] ?? $metadata->contextName();
        $this->date = $cited->date;
        $this->firstDate = $cited->firstDate;
        $this->doi = $cited->doi;
        $this->url = url()->forAnyLanguage($cited->url);
        $this->abstract = (string) preg_replace('/\s+/u', ' ', $metadata::plain($cited->abstract->best()));
        $this->keywords = $metadata->terms('keywords')[$locale] ?? $metadata->terms('keywords')[$metadata->locale] ?? [];
        $this->languages = collect($metadata->files())->map(fn (WorkFile $file) => $file->language)
            ->push($metadata->locale)->filter()->unique()->sort()->values()->all();
    }

    /**
     * Nameless authors are named only beside others: with nobody else a citation begins with the title.
     *
     * @param  Collection<int, Contributor>|null  $contributors  if not those of what is cited
     * @return list<array{family: string, given?: string}>
     */
    public function names(ContributorRoleType $role, ?Collection $contributors = null): array
    {
        $contributors ??= $this->cited->contributors;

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

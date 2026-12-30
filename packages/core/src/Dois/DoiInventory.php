<?php

namespace Pkp\Core\Dois;

use Illuminate\Support\Collection;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/**
 * What of a submission has a DOI or can have one. The list for the managers, marking and depositing all start from here,
 * also for what belongs to no submission.
 */
final readonly class DoiInventory
{
    public function __construct(private DoiSettings $settings) {}

    /** @return list<string> relations of the submissions. Load these before asking for more than one */
    public static function relations(): array
    {
        return array_map(fn (string $relation) => "$relation.doi", array_values(array_filter(DoiSettings::possibleTypes())));
    }

    /** @return list<string> the same for versions */
    public static function relationsOfVersions(): array
    {
        return array_values(preg_filter('/^publications\./', '', array_filter(DoiSettings::possibleTypes())));
    }

    /**
     * One version for every DOI, the newest first: the newest that is published,
     * or the newest if none is.
     *
     * @return list<VersionDois>
     */
    public function versions(Submission $submission): array
    {
        return $this->families($submission)
            ->map(function (Collection $versions) use ($submission) {
                $publication = $versions->first(fn (Publication $version) => $version->isPublished()) ?? $versions->first();

                return new VersionDois($publication, $versions->contains('publication_id', $submission->current_publication_id), $this->entries($publication, $versions));
            })
            ->values()->all();
    }

    /**
     * Those that are registered as a work: with a DOI and online, the newest
     * first. An older version with the same DOI is not among them.
     *
     * @return list<Publication>
     */
    public function publishedVersions(Submission $submission): array
    {
        return collect($this->versions($submission))
            ->map(fn (VersionDois $version) => $version->publication)
            ->filter(fn (Publication $version) => $version->isPublished() && $version->doi !== null)
            // A context that gives out a DOI per version now may have had one for all before.
            ->unique('doi_id')
            ->values()->all();
    }

    /**
     * What a version has, and what the others with the same DOIs have alone, such as the reviews about them.
     *
     * @param  Collection<int, Publication>  $versions  all with the same DOIs
     * @return list<DoiEntry>
     */
    public function entries(Publication $publication, Collection $versions): array
    {
        $others = $versions->toBase()->reject(fn (Publication $version) => $version->is($publication))->flatMap($this->of(...));

        return [...$this->of($publication), ...$others->whereNull('sameAs')];
    }

    /** @return list<DoiEntry> of a version, or of something that belongs to no submission */
    public function of(Model $item): array
    {
        return array_values(array_filter(app(DoiItems::class)->of($item), fn (DoiEntry $entry) => $this->settings->has($entry->type)));
    }

    /**
     * The DOIs an agency can be told about.
     *
     * @param  list<string>|null  $types  all if null
     * @return Collection<int, Doi>
     */
    public function published(Model $subject, ?array $types = null): Collection
    {
        $entries = $subject instanceof Submission
            ? array_merge([], ...array_map(fn (VersionDois $version) => $version->entries, $this->versions($subject)))
            : $this->of($subject);

        return self::dois(array_filter($entries, fn (DoiEntry $entry) => $entry->isPublished && ($types === null || in_array($entry->type, $types, true))));
    }

    /**
     * Those of all versions, whatever their state.
     *
     * @return Collection<int, Doi>
     */
    public function all(Model $subject): Collection
    {
        return self::dois($subject instanceof Submission
            ? $this->families($subject)->collapse()->sortBy('publication_id')->flatMap($this->of(...))->all()
            : $this->of($subject));
    }

    /**
     * @param  array<int, DoiEntry>  $entries
     * @return Collection<int, Doi>
     */
    private static function dois(array $entries): Collection
    {
        return collect($entries)->map(fn (DoiEntry $entry) => $entry->doi())->filter()->unique('doi_id')->values();
    }

    /** @return Collection<string, Collection<int, Publication>> */
    private function families(Submission $submission): Collection
    {
        return collect($submission->publications->all())
            ->each(fn (Publication $version) => $version->setRelation('submission', $submission))
            ->sortByDesc(fn (Publication $version) => [...$version->versionRank(), $version->id])
            ->groupBy($this->settings->family(...));
    }
}

<?php

namespace App\Dois;

use App\Enums\DoiType;
use App\Enums\PublicationStatus;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use Illuminate\Support\Collection;

/**
 * What of a submission or an issue has a DOI or can have one. The list for the
 * managers, marking and depositing all start from here.
 */
final readonly class DoiInventory
{
    /** Load these before asking for more than one submission. */
    public const array RELATIONS = [
        'publications.doi', 'publications.galleys.doi', 'reviewAssignments.doi', 'reviewAssignments.reviewRound',
    ];

    public function __construct(private DoiSettings $settings) {}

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
                $isCurrent = $versions->contains('publication_id', $submission->current_publication_id);

                return new VersionDois($publication, $isCurrent, [
                    ...$this->ofPublication($publication),
                    ...$this->ofReviews($submission, $versions, $isCurrent),
                ]);
            })
            ->values()->all();
    }

    /**
     * Those that are registered as an article: with a DOI and online, the
     * newest first. An older version with the same DOI is not among them.
     *
     * @return list<Publication>
     */
    public function publishedVersions(Submission $submission): array
    {
        return collect($this->versions($submission))
            ->map(fn (VersionDois $version) => $version->publication->setRelation('submission', $submission))
            ->filter(fn (Publication $version) => $version->isPublished() && $version->doi !== null)
            // A journal that gives out a DOI per version now may have had one for all before.
            ->unique('doi_id')
            ->values()->all();
    }

    /** @return list<DoiEntry> */
    public function ofIssue(Issue $issue): array
    {
        return $this->settings->has(DoiType::Issue)
            ? [DoiEntry::of($issue, $issue->published)]
            : [];
    }

    /**
     * The DOIs an agency can be told about.
     *
     * @param  list<DoiType>|null  $types  all if null
     * @return Collection<int, Doi>
     */
    public function published(Submission|Issue $subject, ?array $types = null): Collection
    {
        $entries = $subject instanceof Issue
            ? $this->ofIssue($subject)
            : array_merge([], ...array_map(fn (VersionDois $version) => $version->entries, $this->versions($subject)));

        return collect($entries)
            ->filter(fn (DoiEntry $entry) => $entry->isPublished && ($types === null || in_array($entry->type, $types, true)))
            ->map(fn (DoiEntry $entry) => $entry->doi)
            ->filter()
            ->unique('doi_id')
            ->values();
    }

    /**
     * Those of all versions, whatever their state.
     *
     * @return Collection<int, Doi>
     */
    public function all(Submission|Issue $subject): Collection
    {
        if ($subject instanceof Issue) {
            return collect([$this->settings->has(DoiType::Issue) ? $subject->doi : null])->filter()->values();
        }

        return collect([
            ...$subject->publications->flatMap(fn (Publication $publication) => array_column($this->ofPublication($publication), 'doi')),
            ...array_column($this->ofReviews($subject, $subject->publications, true), 'doi'),
        ])->filter()->unique('doi_id')->values();
    }

    /** @return Collection<string, Collection<int, Publication>> */
    private function families(Submission $submission): Collection
    {
        return collect($submission->publications->all())
            ->sortByDesc(fn (Publication $version) => [...$version->versionRank(), $version->id])
            ->groupBy($this->settings->family(...));
    }

    /** @return list<DoiEntry> */
    private function ofPublication(Publication $publication): array
    {
        return [
            ...$this->settings->has(DoiType::Publication)
                ? [DoiEntry::of($publication, $publication->isPublished())]
                : [],
            ...$this->settings->has(DoiType::Galley)
                ? $publication->galleys->map(fn (Galley $galley) => DoiEntry::of($galley, $publication->isPublished()))->all()
                : [],
        ];
    }

    /**
     * Reviews of a version that is not in the list any more belong to the current one.
     *
     * @param  Collection<int, Publication>  $versions
     * @return list<DoiEntry>
     */
    private function ofReviews(Submission $submission, Collection $versions, bool $isCurrent): array
    {
        if (! $this->settings->has(DoiType::Review)) {
            return [];
        }

        $published = $submission->publications->where('status', PublicationStatus::Published)->modelKeys();
        $known = $submission->publications->modelKeys();

        return $submission->reviewAssignments
            ->filter(CitableReviews::includes(...))
            ->filter(function (ReviewAssignment $review) use ($versions, $isCurrent, $known) {
                $publicationId = $review->reviewRound?->publication_id;

                return $versions->contains('publication_id', $publicationId) || ($isCurrent && ! in_array($publicationId, $known, true));
            })
            ->map(fn (ReviewAssignment $review) => DoiEntry::of(
                $review,
                // A review is public once the version it is about is.
                in_array($review->reviewRound?->publication_id, $published, true),
            ))
            ->values()->all();
    }
}

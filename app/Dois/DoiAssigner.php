<?php

namespace App\Dois;

use App\Activity\ActivityLog;
use App\Enums\DoiType;
use App\Enums\SubmissionLogEvent;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\Site;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Gives DOIs to what has none yet, as the settings of the journal say.
 *
 * What cannot get one, e.g. because the pattern needs a volume and there is no
 * issue, is reported and does not stop the rest.
 */
final readonly class DoiAssigner
{
    public function __construct(private SuffixGenerator $suffixes, private ActivityLog $log) {}

    /**
     * To the publication, its galleys and its public reviews.
     *
     * @param  User|null  $actor  null if the system does it
     * @return list<DoiProblem>
     */
    public function assignTo(Publication $publication, ?User $actor): array
    {
        $publication->loadMissing(['submission.journal', 'galleys']);
        $settings = new DoiSettings($publication->submission->journal);
        /** @var Collection<int, ReviewAssignment> $reviews */
        $reviews = $settings->has(DoiType::Review)
            ? CitableReviews::query()->where('submission_id', $publication->submission_id)->whereNull('doi_id')
                // Also about versions with the same DOI: only one of these is in the list.
                ->whereHas('reviewRound', fn (Builder $rounds) => $rounds->whereIn('publication_id', $this->family($publication, $settings)->pluck('publication_id')))->get()
            : collect();

        $problems = [
            $this->assign($publication, $settings, $actor),
            ...$publication->galleys->map(fn (Galley $galley) => $this->assign($galley->setRelation('publication', $publication), $settings, $actor)),
            ...$reviews->map(fn (ReviewAssignment $review) => $this->assign($review, $settings, $actor)),
        ];

        return array_values(array_filter($problems));
    }

    /** @return list<DoiProblem> */
    public function assignToIssue(Issue $issue, ?User $actor): array
    {
        $problem = $this->assign($issue, new DoiSettings($issue->loadMissing('journal')->journal), $actor);

        return $problem === null ? [] : [$problem];
    }

    /** One thing alone, e.g. a galley that was just added. */
    public function assign(Publication|Galley|Issue|ReviewAssignment $item, DoiSettings $settings, ?User $actor): ?DoiProblem
    {
        $type = DoiType::of($item);

        if (! $settings->has($type) || $item->doi_id !== null) {
            return null;
        }

        try {
            DB::transaction(function () use ($item, $settings, $type, $actor) {
                $this->lock();
                $item->setAttribute('doi_id', $item->newQueryWithoutRelationships()->toBase()->where($item->getKeyName(), $item->id)->value('doi_id'));

                if ($item->doi_id === null) {
                    $doi = $this->ofOtherVersion($item, $settings) ?? $this->create($settings, $this->newName($item, $settings, $type));
                    $this->attach($item, $doi, $settings, $actor);
                }

                $item->syncOriginalAttribute('doi_id');
            });
        } catch (CannotCreateDoi $problem) {
            return new DoiProblem($type, $item->id, $problem->reason, $problem->getMessage());
        }

        return null;
    }

    /** Used by nothing else, in any journal. Ask inside a transaction, after lock(). */
    public function isFree(string $doi): bool
    {
        return ! Doi::query()->where('doi', $doi)->exists();
    }

    /**
     * One DOI after the other, so that no two things get the same. Older data can
     * have duplicates, therefore the table has no unique index.
     */
    public function lock(): void
    {
        Site::query()->toBase()->lockForUpdate()->first();
    }

    public function create(DoiSettings $settings, string $name): Doi
    {
        return Doi::create(['context_id' => $settings->journal->id, 'doi' => $name]);
    }

    /** Versions that share their DOI get it together. The date of the last change stays: it is about the content. */
    public function attach(Publication|Galley|Issue|ReviewAssignment $item, Doi $doi, DoiSettings $settings, ?User $actor): void
    {
        $ids = match (true) {
            $item instanceof Publication => $this->family($item, $settings)->whereNull('doi_id')->pluck('publication_id')->push($item->id),
            $item instanceof Galley => $this->twins($item, $settings)->whereNull('doi_id')->pluck('galley_id')->push($item->id),
            default => [$item->id],
        };

        $item->newQueryWithoutRelationships()->toBase()->whereIn($item->getKeyName(), $ids)->update(['doi_id' => $doi->id]);
        $item->setAttribute('doi_id', $doi->id)->syncOriginalAttribute('doi_id')->setRelation('doi', $doi);

        if ($item instanceof Publication) {
            $this->log->record($item->submission, SubmissionLogEvent::MetadataUpdated, $actor);
        }
    }

    /** A version made while DOIs were off, for example, takes the DOI that the others have. */
    private function ofOtherVersion(Publication|Galley|Issue|ReviewAssignment $item, DoiSettings $settings): ?Doi
    {
        $others = match (true) {
            $item instanceof Publication => $this->family($item, $settings),
            $item instanceof Galley => $this->twins($item, $settings),
            default => collect(),
        };
        $id = $others->whereNotNull('doi_id')->last()?->doi_id;

        return $id === null ? null : Doi::findOrFail($id);
    }

    /** @return Collection<int, Publication> the versions with the same DOI, the oldest first */
    private function family(Publication $publication, DoiSettings $settings): Collection
    {
        return Publication::query()->where('submission_id', $publication->submission_id)->orderBy('publication_id')->get()
            ->filter(fn (Publication $version) => $settings->family($version) === $settings->family($publication));
    }

    /**
     * The same galley in the versions that share their DOIs. It is known by its
     * name, because every version has copies. If a version has two of that name,
     * nobody can tell.
     *
     * @return Collection<int, Galley> the oldest first
     */
    private function twins(Galley $galley, DoiSettings $settings): Collection
    {
        return Galley::query()->whereIn('publication_id', $this->family($galley->publication, $settings)->pluck('publication_id'))
            ->where(['label' => $galley->label, 'locale' => $galley->locale])
            ->orderBy('publication_id')->get()
            ->groupBy('publication_id')
            ->pipe(fn (Collection $versions) => $versions->every(fn (Collection $galleys) => $galleys->count() === 1) ? $versions->flatten(1) : collect())
            ->reject(fn (Galley $other) => $other->id === $galley->id)
            ->values();
    }

    private function newName(Publication|Galley|Issue|ReviewAssignment $item, DoiSettings $settings, DoiType $type): string
    {
        if ($settings->prefix === null) {
            throw new CannotCreateDoi('prefix_missing', __('doi.exceptions.missingPrefix'));
        }

        if ($settings->isManual()) {
            throw new CannotCreateDoi('manual_suffix', __('doi.editor.customSuffixMissing'));
        }

        // There is no pattern for reviews.
        if ($settings->usesPattern() && $type !== DoiType::Review) {
            $name = $settings->prefix.'/'.$this->suffixes->fromPattern(
                $settings->pattern($type) ?? throw new CannotCreateDoi('pattern_missing', __('doi.manager.settings.doiSuffixPattern.required')),
                $item,
                $settings,
            );

            return $this->isFree($name)
                ? $name
                : throw new CannotCreateDoi('duplicate', __('doi.editor.doiSuffixCustomIdentifierNotUnique')." ($name)");
        }

        do {
            $name = $settings->prefix.'/'.$this->suffixes->random();
        } while (! $this->isFree($name));

        return $name;
    }
}

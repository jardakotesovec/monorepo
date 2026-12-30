<?php

namespace Pkp\Core\Dois;

use Illuminate\Database\Eloquent\Collection as Models;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/**
 * Gives DOIs to what has none yet, as the settings of the context say.
 *
 * What cannot get one, e.g. because the pattern needs pages and there are
 * none, is reported and does not stop the rest.
 */
final readonly class DoiAssigner
{
    public function __construct(private DoiItems $items, private SuffixGenerator $suffixes, private ActivityLog $log) {}

    /**
     * To the publication, what belongs to it, and its public reviews.
     *
     * @param  User|null  $actor  null if the system does it
     * @return list<DoiProblem>
     */
    public function assignTo(Publication $publication, ?User $actor): array
    {
        $settings = new DoiSettings($publication->loadMissing('submission.context')->submission->context);
        // All at once, or each version asks for what it consists of.
        $versions = $this->family($publication, $settings)->except([$publication->id])->load(DoiInventory::relationsOfVersions());
        $problems = [];

        foreach (new DoiInventory($settings)->entries($publication, $versions) as $entry) {
            // Nobody waits for the DOI of a review whose version was deleted. It can be assigned by hand.
            if ($entry->version !== null) {
                $problems[] = $this->assign($entry, $settings, $actor);
            }
        }

        return array_values(array_filter($problems));
    }

    /** One thing alone, e.g. a file that was just added, or something that belongs to no submission. */
    public function assign(DoiEntry $entry, DoiSettings $settings, ?User $actor): ?DoiProblem
    {
        $item = $entry->item;

        if (! $settings->has($entry->type) || $item->getAttribute('doi_id') !== null) {
            return null;
        }

        try {
            DB::transaction(function () use ($entry, $item, $settings, $actor) {
                $this->lock();
                $present = $item->newQueryWithoutRelationships()->toBase()->where($item->getKeyName(), $item->getKey())->value('doi_id');
                $item->setAttribute('doi_id', $present);

                if ($present === null) {
                    // A version made while DOIs were off, for example, takes the DOI that the others have.
                    $copies = $this->copies($entry, $settings);
                    $id = $copies->whereNotNull('doi_id')->last()?->getAttribute('doi_id');
                    $this->give($entry, $copies, $id === null ? $this->create($settings, $this->newName($entry, $settings)) : Doi::findOrFail($id), $actor);
                }

                $item->syncOriginalAttribute('doi_id');
            });
        } catch (CannotCreateDoi $problem) {
            return new DoiProblem($entry->type, $item->getKey(), $problem->reason, $problem->getMessage());
        }

        return null;
    }

    /** Used by nothing else, in any context. Ask inside a transaction, after lock(). */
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
        return Doi::create(['context_id' => $settings->context->id, 'doi' => $name]);
    }

    /** Versions that share their DOI get it together. The date of the last change stays: it is about the content. */
    public function attach(DoiEntry $entry, Doi $doi, DoiSettings $settings, ?User $actor): void
    {
        $this->give($entry, $this->copies($entry, $settings), $doi, $actor);
    }

    /** @param Collection<int, Model> $copies */
    private function give(DoiEntry $entry, Collection $copies, Doi $doi, ?User $actor): void
    {
        $item = $entry->item;
        $ids = $copies->whereNull('doi_id')->map->getKey()->push($item->getKey());

        $item->newQueryWithoutRelationships()->toBase()->whereIn($item->getKeyName(), $ids)->update(['doi_id' => $doi->id]);
        $item->setAttribute('doi_id', $doi->id)->syncOriginalAttribute('doi_id')->setRelation('doi', $doi);

        if ($item instanceof Publication) {
            $this->log->record($item->submission, SubmissionLogEvent::MetadataUpdated, $actor);
        }
    }

    /**
     * The same thing in the versions that share their DOIs. If a version has two of them, nobody can tell.
     *
     * @return Collection<int, Model> the oldest first
     */
    private function copies(DoiEntry $entry, DoiSettings $settings): Collection
    {
        if ($entry->sameAs === null || $entry->version === null || ($family = $this->family($entry->version, $settings))->count() < 2) {
            return collect();
        }

        $versions = $family->load(DoiInventory::relationsOfVersions())->toBase()->map(fn (Publication $version) => array_filter(
            $this->items->of($version),
            fn (DoiEntry $other) => $other->type === $entry->type && $other->sameAs === $entry->sameAs,
        ));

        return $versions->contains(fn (array $copies) => count($copies) > 1)
            ? collect()
            : $versions->collapse()->pluck('item')->reject(fn (Model $other) => $other->is($entry->item))->values();
    }

    /** @return Models<int, Publication> the versions with the same DOI, the oldest first */
    private function family(Publication $publication, DoiSettings $settings): Models
    {
        return Publication::query()->where('submission_id', $publication->submission_id)->orderBy('publication_id')->get()
            ->filter(fn (Publication $version) => $settings->family($version) === $settings->family($publication))
            ->each(fn (Publication $version) => $version->setRelation('submission', $publication->submission));
    }

    private function newName(DoiEntry $entry, DoiSettings $settings): string
    {
        if ($settings->prefix === null) {
            throw new CannotCreateDoi('prefix_missing', __('doi.exceptions.missingPrefix'));
        }

        if ($settings->isManual()) {
            throw new CannotCreateDoi('manual_suffix', __('doi.editor.customSuffixMissing'));
        }

        if ($settings->usesPattern($entry->type)) {
            $name = $settings->prefix.'/'.$this->suffixes->fromPattern(
                $settings->pattern($entry->type) ?? throw new CannotCreateDoi('pattern_missing', __('doi.manager.settings.doiSuffixPattern.required')),
                $entry->item,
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

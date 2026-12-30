<?php

namespace Pkp\Core\Dois;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Publication;

/** What happens to DOIs when what they stand for is changed or deleted. */
final readonly class DoiUpkeep
{
    /**
     * What the agency knows is out of date.
     *
     * @param  iterable<int|null>  $doiIds
     */
    public function outdate(iterable $doiIds): void
    {
        Doi::query()->whereKey(collect($doiIds)->filter()->all())
            ->whereIn('status', [DoiStatus::Submitted, DoiStatus::Registered])
            ->update(['status' => DoiStatus::Stale]);
    }

    /**
     * The versions whose DOIs an agency has to be told about again when this one was published or taken offline.
     *
     * @return Collection<int, Publication>
     */
    public function versionsConcerned(Publication $publication): Collection
    {
        $settings = new DoiSettings($publication->submission->loadMissing('context')->context);
        $versions = $publication->submission->publications()->where('status', PublicationStatus::Published)->whereKeyNot($publication->id)->get()
            ->each(fn (Publication $version) => $version->setRelation('submission', $publication->submission));
        $family = $settings->family($publication);

        // The DOIs of the other versions say which version is newer.
        return $settings->versioned && ! $versions->contains(fn (Publication $version) => $settings->family($version) === $family)
            ? $versions->push($publication)
            : new Collection([$publication]);
    }

    /** Unless the agency knows them: nothing has them any more. */
    public function deleteUnused(Context $context): void
    {
        $this->unused($context)->where('status', DoiStatus::Unregistered)->delete();
    }

    /** @return EloquentBuilder<Doi> those of the context that nothing has */
    public function unused(Context $context): EloquentBuilder
    {
        $unused = $context->dois()->getQuery();

        foreach (array_keys(DoiSettings::possibleTypes()) as $type) {
            $table = IdentifiedKind::named($type, $context)->items->getModel()->getTable();
            $unused->whereNotExists(fn (Builder $items) => $items->from($table)->whereColumn("$table.doi_id", 'dois.doi_id'));
        }

        return $unused;
    }
}

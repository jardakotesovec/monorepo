<?php

namespace Pkp\Core\Oai;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as Contexts;
use Illuminate\Support\Collection;
use Illuminate\Support\LazyCollection;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Tombstone;

/**
 * What harvesters find: first what is online, see OaiSource, then what is not any more.
 *
 * The records are listed in the order of their ids. So a page never misses one because another was published or changed in
 * the meantime.
 */
final class OaiRecords
{
    /** @var Contexts<int, Context>|null */
    private ?Contexts $contexts = null;

    /** @param Context|null $only the address asked is the one of this context */
    public function __construct(private readonly OaiSource $source, private readonly ?Context $only = null) {}

    /**
     * @param  array{0: 'live'|'deleted', 1: int}|null  $after  kind and key of the last record of the page before
     * @param  list<string>  $relations
     * @return Collection<int, OaiRecord>
     */
    public function page(OaiFilter $filter, ?array $after, int $size, array $relations = []): Collection
    {
        [$kind, $key] = $after ?? ['live', 0];
        $live = collect();

        if ($kind === 'live') {
            $items = $this->live($filter, $this->contexts());
            $name = $items->getModel()->getQualifiedKeyName();
            $live = $this->read($items->where($name, '>', $key)->orderBy($name)->limit($size), $relations);
        }

        if ($live->count() === $size) {
            return $live;
        }

        return $live->concat($this->deleted($filter)
            ->where('tombstone_id', '>', $kind === 'deleted' ? $key : 0)
            ->orderBy('tombstone_id')->limit($size - $live->count())->get()
            ->map($this->fromTombstone(...)));
    }

    public function count(OaiFilter $filter): int
    {
        return $this->live($filter, $this->contexts())->count() + $this->deleted($filter)->count();
    }

    /** @param list<string> $relations */
    public function find(OaiIdentifier $identifier, array $relations = []): ?OaiRecord
    {
        if ($record = $this->read($this->live(new OaiFilter(identifier: $identifier), $this->contexts()), $relations)->first()) {
            return $record;
        }

        $tombstone = $this->deleted(new OaiFilter)
            ->where('data_object_id', $identifier->id)
            ->where('oai_identifier', (string) $identifier)
            ->first();

        return $tombstone ? $this->fromTombstone($tombstone) : null;
    }

    /** Nothing has changed before. */
    public function earliest(): CarbonImmutable
    {
        $times = array_filter([
            $this->live(new OaiFilter, $this->contexts())->toBase()->min('changed'),
            $this->deleted(new OaiFilter)->toBase()->min('date_deleted'),
        ]);

        return $times === [] ? CarbonImmutable::now() : CarbonImmutable::parse(min($times));
    }

    /** @return LazyCollection<int, OaiRecord> what readers of a context get, or got until it was closed, also if it is not harvested */
    public function ofContext(Context $context, OaiFilter $filter = new OaiFilter): LazyCollection
    {
        $items = $this->live($filter, $context->newCollection([$context]));

        return $items->lazyById(200, $items->getModel()->getQualifiedKeyName(), $items->getModel()->getKeyName())->map($this->source->record(...));
    }

    /** @return Contexts<int, Context> those that let others harvest their works */
    private function contexts(): Contexts
    {
        return $this->contexts ??= ($this->only ? $this->only->newCollection([$this->only]) : OaiSets::contexts())
            ->filter(fn (Context $context) => $context->enabled && $context->enable_oai)->values();
    }

    /**
     * @param  Contexts<int, Context>  $contexts
     * @return Builder<covariant Model>
     */
    private function live(OaiFilter $filter, Contexts $contexts): Builder
    {
        $isOwnSet = isset($this->source->names()->sets[$filter->set]);
        $live = $this->source->live($contexts, $filter)
            ->whereIn('submissions.context_id', $contexts->modelKeys())
            ->when($filter->submissionId, fn (Builder $items, int $id) => $items->where('submissions.submission_id', $id))
            ->when($filter->set !== null && ! $isOwnSet, fn (Builder $items) => OaiSets::limit($items, $filter->set, $contexts));
        $item = $live->getModel();

        // Around it, or the column `changed` could not be asked for.
        return $item->newQuery()->fromSub($live, $item->getTable())->setEagerLoads($live->getEagerLoads())
            ->when($filter->from, fn (Builder $items, CarbonImmutable $from) => $items->where('changed', '>=', $this->toDatabase($from)))
            ->when($filter->before, fn (Builder $items, CarbonImmutable $before) => $items->where('changed', '<', $this->toDatabase($before)));
    }

    /** @return Builder<Tombstone> */
    private function deleted(OaiFilter $filter): Builder
    {
        return Tombstone::query()
            ->when($this->only, fn (Builder $tombstones, Context $context) => $tombstones->inSet($context))
            ->when($filter->from, fn (Builder $tombstones, CarbonImmutable $from) => $tombstones->where('date_deleted', '>=', $this->toDatabase($from)))
            ->when($filter->before, fn (Builder $tombstones, CarbonImmutable $before) => $tombstones->where('date_deleted', '<', $this->toDatabase($before)))
            // As it was called then.
            ->when($filter->set !== null, fn (Builder $tombstones) => $tombstones->where(fn (Builder $set) => $set
                ->where('set_spec', $filter->set)
                ->orWhereRaw("set_spec like ? escape '!'", [str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $filter->set).':%'])
                ->when(isset($this->source->names()->sets[$filter->set]), fn (Builder $set) => $set
                    ->orWhere(fn (Builder $others) => $others->whereField($filter->set, true)))));
    }

    /**
     * @param  Builder<covariant Model>  $items
     * @param  list<string>  $relations
     * @return Collection<int, OaiRecord>
     */
    private function read(Builder $items, array $relations): Collection
    {
        return $items->with($relations)->get()->toBase()->map($this->source->record(...));
    }

    private function fromTombstone(Tombstone $tombstone): OaiRecord
    {
        return OaiRecord::deleted($tombstone, array_keys($this->source->names()->sets));
    }

    private function toDatabase(CarbonImmutable $time): string
    {
        return $time->setTimezone(config('app.timezone'))->format('Y-m-d H:i:s');
    }
}

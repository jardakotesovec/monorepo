<?php

namespace Pkp\Core\Oai;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\Tombstone;

/**
 * Remembers which records are gone, so that harvesters delete them, too. There
 * is a tombstone for every record that was online and is not any more.
 */
final readonly class Tombstones
{
    private OaiRecords $records;

    public function __construct(private OaiSource $source)
    {
        $this->records = new OaiRecords($source);
    }

    /**
     * One record is gone, unless something else has taken its place.
     *
     * @param  Publication  $work  that readers got
     * @param  list<string>  $sets  beside that of its context and section, see OaiNames
     */
    public function bury(OaiIdentifier $identifier, Publication $work, array $sets = []): void
    {
        $work->loadMissing(['section', 'submission.context']);

        $isKnown = Tombstone::query()->where('data_object_id', $identifier->id)->where('oai_identifier', (string) $identifier)->exists();

        if (! $isKnown && $this->online($work->submission->context, new OaiFilter(identifier: $identifier))->isEmpty()) {
            $this->write((string) $identifier, $work, $sets);
        }
    }

    /** A version of it came online or went offline. What readers find now is not gone. */
    public function removeOutdated(Submission $submission): void
    {
        $this->remove($this->online($submission->context, new OaiFilter(submissionId: $submission->id))->collect());
    }

    /** The context went offline, or is about to be deleted. */
    public function closed(Context $context): void
    {
        foreach ($this->records->ofContext($context)->chunk(200) as $records) {
            $known = Tombstone::query()->whereIn('oai_identifier', $records->pluck('identifier'))->pluck('oai_identifier')->all();

            foreach ($records->whereNotIn('identifier', $known) as $record) {
                // The first set is that of the context and the section.
                $this->write($record->identifier, $record->work(), array_slice($record->sets, 1));
            }
        }
    }

    public function opened(Context $context): void
    {
        foreach ($this->records->ofContext($context)->chunk(200) as $records) {
            $this->remove($records->collect());
        }
    }

    /**
     * Whether harvesters get it does not matter: they may do so again later.
     *
     * @return LazyCollection<int, OaiRecord>
     */
    private function online(Context $context, OaiFilter $filter): LazyCollection
    {
        return $context->enabled ? $this->records->ofContext($context, $filter) : LazyCollection::empty();
    }

    /** @param Collection<int, OaiRecord> $records */
    private function remove(Collection $records): void
    {
        Tombstone::query()->whereIn('oai_identifier', $records->pluck('identifier'))->delete();
    }

    /** @param list<string> $sets */
    private function write(string $identifier, Publication $work, array $sets): void
    {
        $context = $work->submission->context;

        DB::transaction(function () use ($identifier, $work, $context, $sets) {
            $tombstone = Tombstone::create([
                'data_object_id' => OaiIdentifier::parse($identifier, $this->source->names()->record)->id,
                'date_deleted' => now(),
                'set_spec' => OaiSets::of($context, $work->section),
                'set_name' => OaiSets::nameOf($work->section ?? $context, $context),
                'oai_identifier' => $identifier,
                ...array_fill_keys($sets, true),
            ]);

            foreach (array_filter([$context, $work->section]) as $source) {
                $tombstone->setObjects()->make()->source()->associate($source)->save();
            }
        });
    }
}

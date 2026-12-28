<?php

namespace App\Actions\Publications;

use App\Enums\CitationProcessingStatus;
use App\Exceptions\StateConflict;
use App\Fields\Field;
use App\Jobs\LookUpReference;
use App\Models\Citation;
use App\Models\Journal;
use App\Models\Publication;
use App\References\Identifiers;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Sends references to the queue, where LookUpReference finds out what they are. */
final readonly class LookUpReferences
{
    public function __construct(private Identifiers $identifiers) {}

    public static function isPossibleIn(Journal $journal): bool
    {
        return $journal->citations_metadata_lookup && ! config('ojs.sandbox');
    }

    /** @param Collection<int, Citation> $citations */
    public function start(Collection $citations): void
    {
        foreach ($citations as $citation) {
            $citation->update(['processing_status' => CitationProcessingStatus::Queued]);
            LookUpReference::dispatch($citation->id)->afterCommit();
        }
    }

    /**
     * From the beginning: only what the author wrote is left, changes by hand are gone.
     *
     * @param  Collection<int, Citation>  $citations  of the publication
     */
    public function again(Publication $publication, Collection $citations): void
    {
        if (! self::isPossibleIn($publication->submission->journal)) {
            throw new StateConflict('lookup_disabled', __('publication.references.lookupDisabled'));
        }

        DB::transaction(function () use ($citations) {
            foreach ($citations as $citation) {
                $found = array_filter(Citation::fieldDefinitions(), fn (Field $field) => ! $field->readOnly && $field->plugin === null);
                $citation->fill([...array_map(fn () => null, $found), ...$this->identifiers->in($citation->raw_citation)]);
            }

            $this->start($citations);
        });
    }
}

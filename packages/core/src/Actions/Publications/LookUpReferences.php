<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\CitationProcessingStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Fields\Field;
use Pkp\Core\Jobs\LookUpReference;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\References\Identifiers;

/** Sends references to the queue, where LookUpReference finds out what they are. */
final readonly class LookUpReferences
{
    public function __construct(private Identifiers $identifiers) {}

    public static function isPossibleIn(Context $context): bool
    {
        return $context->citations_metadata_lookup && ! config('pkp.sandbox');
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
        if (! self::isPossibleIn($publication->submission->context)) {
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

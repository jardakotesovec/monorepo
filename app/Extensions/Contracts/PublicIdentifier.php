<?php

namespace App\Extensions\Contracts;

use App\Enums\IdentifiedKind;
use App\Identifiers\CannotMakeIdentifier;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;

/**
 * Another public identifier than the DOI, e.g. the URN of a national library.
 *
 * Its values are in a field of the plugin that has the name of the identifier:
 *
 *     $this->addFields(Publication::class, Field::string('urn')->storedAs('pub-id::other::urn')->readOnly());
 *
 * The application gives them out, keeps them unique in the journal, shows them
 * to readers and to search engines, and has the API for them.
 */
interface PublicIdentifier
{
    /** Of the field, and in addresses of the API. In camelCase it is the same. */
    public function name(): string;

    /** What people call it, e.g. "URN". */
    public function title(): string;

    /** @return list<IdentifiedKind> what gets one in this journal */
    public function kinds(Journal $journal): array;

    /**
     * What this would be called.
     *
     * @throws CannotMakeIdentifier e.g. because it is typed in by hand, or needs an issue and there is none
     */
    public function make(Publication|Galley|SubmissionFile|Issue $item, Journal $journal): string;

    /** Whether people type it in. Otherwise they can only take what make() gives. */
    public function isManual(Journal $journal): bool;

    /** The text of a button for complete(), e.g. "Add check number", or null if there is nothing to add. */
    public function completion(Journal $journal): ?string;

    /** What was typed in, with what can be computed, e.g. a check digit. Unchanged if there is nothing to add. */
    public function complete(string $value, Journal $journal): string;

    /** Why it cannot be used, in words for people, or null if it can. Other items with the same value are not its concern. */
    public function problem(string $value, Journal $journal): ?string;

    /** Where readers find what has the identifier, or null if there is no such address. */
    public function url(string $value, Journal $journal): ?string;
}

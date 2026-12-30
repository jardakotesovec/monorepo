<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Identifiers\CannotMakeIdentifier;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/**
 * Another public identifier than the DOI, e.g. the URN of a national library.
 *
 * Its values are in a field of the plugin that has the name of the identifier:
 *
 *     $this->addFields(Publication::class, Field::string('urn')->storedAs('pub-id::other::urn')->readOnly());
 *
 * The application gives them out, keeps them unique in the context, shows them
 * to readers and to search engines, and has the API for them.
 */
interface PublicIdentifier
{
    /** Of the field, and in addresses of the API. In camelCase it is the same. */
    public function name(): string;

    /** What people call it, e.g. "URN". */
    public function title(): string;

    /** @return list<string> what gets one in this context, each the name of an IdentifiedKind */
    public function kinds(Context $context): array;

    /**
     * What this would be called.
     *
     * @throws CannotMakeIdentifier e.g. because it is typed in by hand, or needs something that is not there yet
     */
    public function make(Model $item, Context $context): string;

    /** Whether people type it in. Otherwise they can only take what make() gives. */
    public function isManual(Context $context): bool;

    /** The text of a button for complete(), e.g. "Add check number", or null if there is nothing to add. */
    public function completion(Context $context): ?string;

    /** What was typed in, with what can be computed, e.g. a check digit. Unchanged if there is nothing to add. */
    public function complete(string $value, Context $context): string;

    /** Why it cannot be used, in words for people, or null if it can. Other items with the same value are not its concern. */
    public function problem(string $value, Context $context): ?string;

    /** Where readers find what has the identifier, or null if there is no such address. */
    public function url(string $value, Context $context): ?string;
}

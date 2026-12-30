<?php

namespace Pkp\Core\Identifiers;

use Illuminate\Database\Eloquent\Builder;
use InvalidArgumentException;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Fields\Field;
use Pkp\Core\Fields\FieldRegistry;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;

/** All things of one kind in a context that can have a DOI or another public identifier. IdentifiedKinds lists those of the application. */
final readonly class IdentifiedKind
{
    // Those of all applications. The names are stored.

    /** A version of a work. */
    public const string WORK = 'publication';

    /** What readers get of it, see ApplicationDefinition::representation(). */
    public const string REPRESENTATION = 'representation';

    public const string FILE = 'file';

    /** A public review of the work. */
    public const string REVIEW = 'peerReview';

    /**
     * @param  Builder<covariant Model>  $items
     * @param  string|null  $path  in the addresses of public identifiers. Null if it gets DOIs only
     */
    public function __construct(public string $name, public Builder $items, public ?string $path) {}

    /** @throws InvalidArgumentException if the application does not list it */
    public static function named(string $name, Context $context): self
    {
        return array_find(app(IdentifiedKinds::class)->in($context), fn (self $kind) => $kind->name === $name)
            ?? throw new InvalidArgumentException("Nothing in IdentifiedKinds is called [$name].");
    }

    /** @throws InvalidArgumentException if the application does not list it */
    public static function of(Model $item, Context $context): self
    {
        return array_find(app(IdentifiedKinds::class)->in($context), fn (self $kind) => $kind->items->getModel()::class === $item::class)
            ?? throw new InvalidArgumentException('Nothing in IdentifiedKinds is a ['.$item::class.'].');
    }

    /** Where things like this keep the identifier. Null if they cannot have it. */
    public static function fieldOf(Model $item, PublicIdentifier $identifier): ?Field
    {
        return app(FieldRegistry::class)->for($item::class)[$identifier->name()] ?? null;
    }

    /** The version that something is or belongs to, or null if it belongs to none. */
    public static function versionOf(Model $item): ?Publication
    {
        return match (true) {
            $item instanceof Publication => $item,
            $item instanceof SubmissionFile => $item->owner instanceof Publication ? $item->owner : $item->owner?->getRelationValue('publication'),
            $item->isRelation('publication') => $item->getRelationValue('publication'),
            default => null,
        };
    }
}

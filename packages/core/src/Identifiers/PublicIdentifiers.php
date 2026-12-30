<?php

namespace Pkp\Core\Identifiers;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\SubmissionFile;

/** The identifiers beside the DOI that the current context uses. */
final readonly class PublicIdentifiers
{
    public function __construct(private Extensions $extensions) {}

    /** @return list<PublicIdentifier> */
    public function all(): array
    {
        return $this->extensions->all(PublicIdentifier::class);
    }

    /**
     * @param  string  $kind  name of an IdentifiedKind
     * @return list<PublicIdentifier>
     */
    public function for(string $kind, Context $context): array
    {
        return array_values(array_filter($this->all(), fn (PublicIdentifier $identifier) => in_array($kind, $identifier->kinds($context), true)));
    }

    public function find(string $name): ?PublicIdentifier
    {
        return array_find($this->all(), fn (PublicIdentifier $identifier) => $identifier->name() === $name);
    }

    /** @return list<AssignedIdentifier> what it has. Those of a kind that gets none any more stay */
    public function of(Model $item, Context $context): array
    {
        $assigned = [];

        foreach ($this->all() as $identifier) {
            if (IdentifiedKind::fieldOf($item, $identifier) !== null && filled($value = $item->getAttribute($identifier->name()))) {
                $assigned[] = new AssignedIdentifier($identifier->name(), $identifier->title(), $value, $identifier->url($value, $context));
            }
        }

        return $assigned;
    }

    /**
     * Whether nothing else in the context has it, whatever it is. Versions of
     * a work may share theirs, and so may what belongs to them. Ask it after lock().
     */
    public function isFree(PublicIdentifier $identifier, string $value, Model $item, Context $context): bool
    {
        foreach (app(IdentifiedKinds::class)->in($context) as $kind) {
            $field = IdentifiedKind::fieldOf($kind->items->getModel(), $identifier);

            if ($field === null) {
                continue;
            }

            $isTaken = ($item::class === $kind->items->getModel()::class ? self::othersOf($item, $context) : $kind->items)
                ->whereHas('settingRows', fn (Builder $rows) => $rows
                    ->where('setting_name', $field->storageName)
                    ->whereRaw('lower(setting_value) = ?', [mb_strtolower($value)]))
                ->exists();

            if ($isTaken) {
                return false;
            }
        }

        return true;
    }

    /** One after the other in a context, until the end of the transaction, so that no two things get the same. */
    public function lock(Context $context): void
    {
        Context::lockRow($context->id);
    }

    /**
     * What must not share an identifier with it. Versions of a work do, and so do the copies of what belongs to them. Each
     * file has its own.
     *
     * @return Builder<covariant Model>
     */
    public static function othersOf(Model $item, Context $context): Builder
    {
        $query = IdentifiedKind::of($item, $context)->items;
        $version = $item instanceof SubmissionFile ? null : IdentifiedKind::versionOf($item);

        if ($item instanceof Publication) {
            return $query->where('publications.submission_id', '!=', $item->submission_id);
        }

        return $query->whereKeyNot($item->getKey() ?? 0)
            ->when($version, fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->where('publication_id', $version->id)
                ->orWhereDoesntHave('publication', fn (Builder $versions) => $versions->where('submission_id', $version->submission_id))));
    }
}

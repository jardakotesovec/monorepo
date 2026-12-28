<?php

namespace App\Identifiers;

use App\Enums\IdentifiedKind;
use App\Extensions\Contracts\PublicIdentifier;
use App\Extensions\Extensions;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;
use Illuminate\Database\Eloquent\Builder;

/** The identifiers beside the DOI that the current journal uses. */
final readonly class PublicIdentifiers
{
    public function __construct(private Extensions $extensions) {}

    /** @return list<PublicIdentifier> */
    public function all(): array
    {
        return $this->extensions->all(PublicIdentifier::class);
    }

    /** @return list<PublicIdentifier> */
    public function for(IdentifiedKind $kind, Journal $journal): array
    {
        return array_values(array_filter($this->all(), fn (PublicIdentifier $identifier) => in_array($kind, $identifier->kinds($journal), true)));
    }

    public function find(string $name): ?PublicIdentifier
    {
        return array_find($this->all(), fn (PublicIdentifier $identifier) => $identifier->name() === $name);
    }

    /** @return list<AssignedIdentifier> what it has. Those of a kind that gets none any more stay */
    public function of(Publication|Galley|SubmissionFile|Issue $item, Journal $journal): array
    {
        $assigned = [];

        foreach ($this->all() as $identifier) {
            if ($item::field($identifier->name()) !== null && filled($value = $item->getAttribute($identifier->name()))) {
                $assigned[] = new AssignedIdentifier($identifier->name(), $identifier->title(), $value, $identifier->url($value, $journal));
            }
        }

        return $assigned;
    }

    /**
     * Whether nothing else in the journal has it, whatever it is. Versions of
     * an article may share theirs, and so may their galleys. Ask it after lock().
     */
    public function isFree(PublicIdentifier $identifier, string $value, Publication|Galley|SubmissionFile|Issue $item, Journal $journal): bool
    {
        foreach (IdentifiedKind::cases() as $kind) {
            $field = $kind->itemClass()::field($identifier->name());

            if ($field === null) {
                continue;
            }

            $isTaken = ($kind === IdentifiedKind::of($item) ? self::othersOf($item, $journal) : $kind->in($journal))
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

    /** One after the other in a journal, until the end of the transaction, so that no two things get the same. */
    public function lock(Journal $journal): void
    {
        Journal::lockRow($journal->id);
    }

    /**
     * What must not share an identifier with it. Versions of an article do, and
     * so do the copies of a galley in them.
     *
     * @return Builder<Publication>|Builder<Galley>|Builder<SubmissionFile>|Builder<Issue>
     */
    public static function othersOf(Publication|Galley|SubmissionFile|Issue $item, Journal $journal): Builder
    {
        $query = IdentifiedKind::of($item)->in($journal);

        return match (true) {
            $item instanceof Publication => $query->where('publications.submission_id', '!=', $item->submission_id),
            $item instanceof Galley => $query->whereKeyNot($item->id ?? 0)->where(fn (Builder $query) => $query
                ->where('publication_id', $item->publication_id)
                ->orWhereDoesntHave('publication', fn (Builder $publication) => $publication->where('submission_id', $item->publication->submission_id))),
            default => $query->whereKeyNot($item->id ?? 0),
        };
    }
}

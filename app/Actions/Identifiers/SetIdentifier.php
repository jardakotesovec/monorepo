<?php

namespace App\Actions\Identifiers;

use App\Actions\Publications\MarkPublicationChanged;
use App\Enums\IdentifiedKind;
use App\Exceptions\StateConflict;
use App\Extensions\Contracts\PublicIdentifier;
use App\Identifiers\CannotMakeIdentifier;
use App\Identifiers\PublicIdentifiers;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\SubmissionFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Gives something a public identifier, or takes it away. */
final readonly class SetIdentifier
{
    public function __construct(private PublicIdentifiers $identifiers, private MarkPublicationChanged $mark) {}

    /** @param string|null $value has passed PublicIdentifier::problem(). Null takes it away */
    public function handle(PublicIdentifier $identifier, Publication|Galley|SubmissionFile|Issue $item, Journal $journal, ?string $value, User $actor): void
    {
        DB::transaction(function () use ($identifier, $item, $journal, $value, $actor) {
            $this->identifiers->lock($journal);

            if ($value !== null && ! in_array(IdentifiedKind::of($item), $identifier->kinds($journal), true)) {
                throw new StateConflict('identifier_not_used', __('manager.identifiers.error.notUsed', ['identifier' => $identifier->title()]));
            }

            if ($value !== null && ! $this->identifiers->isFree($identifier, $value, $item, $journal)) {
                throw new StateConflict('identifier_in_use', __('manager.identifiers.error.inUse', ['identifier' => $value]));
            }

            $item->refresh()->forceFill([$identifier->name() => $value])->save();

            if ($item instanceof Publication || $item instanceof Galley) {
                $this->mark->handle($item instanceof Galley ? $item->publication : $item, $actor);
            }
        });
    }

    /**
     * What the settings of the journal make of it. Nothing happens if it has one already.
     *
     * @throws CannotMakeIdentifier|StateConflict
     */
    public function assign(PublicIdentifier $identifier, Publication|Galley|SubmissionFile|Issue $item, Journal $journal, User $actor): void
    {
        if (blank($item->getAttribute($identifier->name()))) {
            $this->handle($identifier, $item, $journal, $identifier->make($item, $journal), $actor);
        }
    }
}

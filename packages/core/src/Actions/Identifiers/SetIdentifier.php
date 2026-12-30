<?php

namespace Pkp\Core\Actions\Identifiers;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\MarkPublicationChanged;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Identifiers\CannotMakeIdentifier;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** Gives something a public identifier, or takes it away. */
final readonly class SetIdentifier
{
    public function __construct(private PublicIdentifiers $identifiers, private MarkPublicationChanged $mark) {}

    /** @param string|null $value has passed PublicIdentifier::problem(). Null takes it away */
    public function handle(PublicIdentifier $identifier, Model $item, Context $context, ?string $value, User $actor): void
    {
        DB::transaction(function () use ($identifier, $item, $context, $value, $actor) {
            $this->identifiers->lock($context);

            if ($value !== null) {
                $this->assertUsed($identifier, $item, $context);
            }

            if ($value !== null && ! $this->identifiers->isFree($identifier, $value, $item, $context)) {
                throw new StateConflict('identifier_in_use', __('manager.identifiers.error.inUse', ['identifier' => $value]));
            }

            $item->refresh()->forceFill([$identifier->name() => $value])->save();

            if (! $item instanceof SubmissionFile && $version = IdentifiedKind::versionOf($item)) {
                $this->mark->handle($version, $actor);
            }
        });
    }

    /**
     * What the settings of the context make of it. Nothing happens if it has one already.
     *
     * @throws CannotMakeIdentifier|StateConflict
     */
    public function assign(PublicIdentifier $identifier, Model $item, Context $context, User $actor): void
    {
        $this->assertUsed($identifier, $item, $context);

        if (blank($item->getAttribute($identifier->name()))) {
            $this->handle($identifier, $item, $context, $identifier->make($item, $context), $actor);
        }
    }

    private function assertUsed(PublicIdentifier $identifier, Model $item, Context $context): void
    {
        if (! in_array(IdentifiedKind::of($item, $context)->name, $identifier->kinds($context), true)) {
            throw new StateConflict('identifier_not_used', __('manager.identifiers.error.notUsed', ['identifier' => $identifier->title()]));
        }
    }
}

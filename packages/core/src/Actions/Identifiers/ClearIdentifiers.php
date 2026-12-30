<?php

namespace Pkp\Core\Actions\Identifiers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Extensions\Contracts\PublicIdentifier;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Identifiers\IdentifiedKinds;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/** Takes an identifier away from many things at once, e.g. because the settings have changed. */
final readonly class ClearIdentifiers
{
    public function __construct(private IdentifiedKinds $kinds) {}

    /** From everything in the context, also from what is published. */
    public function ofContext(PublicIdentifier $identifier, Context $context): void
    {
        DB::transaction(fn () => array_map(fn (IdentifiedKind $kind) => $this->from($identifier, $kind->items), $this->kinds->in($context)));
    }

    /** @param Builder<covariant Model> $items of one kind */
    public function from(PublicIdentifier $identifier, Builder $items): void
    {
        $model = $items->getModel();
        $field = IdentifiedKind::fieldOf($model, $identifier);

        if ($field !== null) {
            DB::table($items->getRelation('settingRows')->getRelated()->getTable())
                ->where('setting_name', $field->storageName)
                ->whereIn($model->getKeyName(), $items->select($model->qualifyColumn($model->getKeyName()))->toBase())
                ->delete();
        }
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** The journal or section behind an OAI set that a deleted article was in. */
final class TombstoneSetObject extends Model
{
    protected $table = 'data_object_tombstone_oai_set_objects';

    protected $primaryKey = 'object_id';

    /** @return BelongsTo<Tombstone, $this> */
    public function tombstone(): BelongsTo
    {
        return $this->belongsTo(Tombstone::class, 'tombstone_id');
    }

    /** @return MorphTo<\Illuminate\Database\Eloquent\Model, $this> */
    public function source(): MorphTo
    {
        return $this->morphTo('source', 'assoc_type', 'assoc_id');
    }
}

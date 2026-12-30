<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Models\Concerns\HasSettings;

/** Tells OAI harvesters that a record they may have is no longer public. */
final class Tombstone extends Model
{
    use HasFactory, HasSettings;

    protected $table = 'data_object_tombstones';

    protected $primaryKey = 'tombstone_id';

    protected function casts(): array
    {
        return ['date_deleted' => 'datetime'];
    }

    /** An application has a boolean one for each of its own sets, see OaiNames. */
    public static function fields(): array
    {
        return [];
    }

    /** Of a context or of one of its sections. */
    #[Scope]
    protected function inSet(Builder $query, Context|Section $source): void
    {
        $query->whereHas('setObjects', fn (Builder $objects) => $objects->whereMorphedTo('source', $source));
    }

    /**
     * The context and the section it was in.
     *
     * @return HasMany<TombstoneSetObject, $this>
     */
    public function setObjects(): HasMany
    {
        return $this->hasMany(TombstoneSetObject::class, 'tombstone_id');
    }
}

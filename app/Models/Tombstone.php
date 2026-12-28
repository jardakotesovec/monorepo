<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Tells OAI harvesters that an article they may have is no longer public. */
final class Tombstone extends Model
{
    use HasFactory, HasSettings;

    protected $table = 'data_object_tombstones';

    protected $primaryKey = 'tombstone_id';

    protected function casts(): array
    {
        return ['date_deleted' => 'datetime'];
    }

    public static function fields(): array
    {
        return [
            Field::boolean('driver')->description('Everybody could read the article, see App\Oai\DriverSet.'),
        ];
    }

    /** Of a journal or of one of its sections. */
    #[Scope]
    protected function inSet(Builder $query, Journal|Section $source): void
    {
        $query->whereHas('setObjects', fn (Builder $objects) => $objects->whereMorphedTo('source', $source));
    }

    /**
     * Null once the submission is deleted for good.
     *
     * @return BelongsTo<Submission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'data_object_id');
    }

    /**
     * The journal and the section the article was in.
     *
     * @return HasMany<TombstoneSetObject, $this>
     */
    public function setObjects(): HasMany
    {
        return $this->hasMany(TombstoneSetObject::class, 'tombstone_id');
    }
}

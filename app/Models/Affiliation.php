<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use App\Models\Concerns\NamedByRor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Where a contributor works. A contributor can have several. */
final class Affiliation extends Model
{
    use HasFactory, HasSettings, NamedByRor;

    protected $table = 'author_affiliations';

    protected $primaryKey = 'author_affiliation_id';

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->description('Only for an organisation without a ROR id. Otherwise the name comes from the registry.'),
        ];
    }

    /** @return BelongsTo<Contributor, $this> */
    public function contributor(): BelongsTo
    {
        return $this->belongsTo(Contributor::class, 'author_id');
    }
}

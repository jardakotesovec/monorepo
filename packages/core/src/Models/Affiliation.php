<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\NamedByRor;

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

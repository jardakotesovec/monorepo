<?php

namespace App\Models;

use App\Models\Concerns\HasTerritory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Model;

/** Where a format is sold, from when on, and what it costs there. */
final class Market extends Model
{
    use HasTerritory;

    protected $primaryKey = 'market_id';

    /** @return BelongsTo<PublicationFormat, $this> */
    public function publicationFormat(): BelongsTo
    {
        return $this->belongsTo(PublicationFormat::class, 'publication_format_id');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasTerritory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Model;

/** Where the press may sell a format. `row_setting` is the rest of the world. */
final class SalesRights extends Model
{
    use HasTerritory;

    protected $table = 'sales_rights';

    protected $primaryKey = 'sales_rights_id';

    protected $attributes = ['row_setting' => false];

    protected function casts(): array
    {
        return ['row_setting' => 'boolean'];
    }

    /** @return BelongsTo<PublicationFormat, $this> */
    public function publicationFormat(): BelongsTo
    {
        return $this->belongsTo(PublicationFormat::class, 'publication_format_id');
    }
}

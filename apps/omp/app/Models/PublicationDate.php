<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Model;

/** A day in the life of a format, e.g. when it can be ordered. Its meaning is a code of list 163 of ONIX, its form one of list 55. */
final class PublicationDate extends Model
{
    protected $primaryKey = 'publication_date_id';

    /** @return BelongsTo<PublicationFormat, $this> */
    public function publicationFormat(): BelongsTo
    {
        return $this->belongsTo(PublicationFormat::class, 'publication_format_id');
    }
}

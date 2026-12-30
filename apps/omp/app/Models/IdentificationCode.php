<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Model;

/** A number by which the book trade knows a format, e.g. its ISBN. Which kind it is says list 5 of ONIX. */
final class IdentificationCode extends Model
{
    public const string ISBN_10 = '02';

    public const string ISBN_13 = '15';

    protected $primaryKey = 'identification_code_id';

    public function isIsbn(): bool
    {
        return in_array($this->code, [self::ISBN_10, self::ISBN_13], true);
    }

    /** @return BelongsTo<PublicationFormat, $this> */
    public function publicationFormat(): BelongsTo
    {
        return $this->belongsTo(PublicationFormat::class, 'publication_format_id');
    }
}

<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Links the web and the high resolution variant of the same media file. */
final class VariantGroup extends Model
{
    use HasFactory;

    protected $primaryKey = 'variant_group_id';

    /** @return HasMany<SubmissionFile, $this> */
    public function submissionFiles(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'variant_group_id');
    }
}

<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A file on the private disk. Several submission files can share one, for
 * example when a file is taken to the next stage.
 */
final class StoredFile extends Model
{
    use HasFactory;

    protected $table = 'files';

    protected $primaryKey = 'file_id';

    /** @return HasMany<SubmissionFile, $this> */
    public function submissionFiles(): HasMany
    {
        return $this->hasMany(SubmissionFile::class, 'file_id');
    }

    /** @return HasMany<SubmissionFileRevision, $this> */
    public function revisions(): HasMany
    {
        return $this->hasMany(SubmissionFileRevision::class, 'file_id');
    }
}

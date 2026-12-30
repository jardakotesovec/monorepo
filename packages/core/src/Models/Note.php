<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Pkp\Core\Casts\CleanHtml;

/** A message in a task or discussion, or an editor's note on a submission or file. */
final class Note extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_created';

    public const UPDATED_AT = 'date_modified';

    public $timestamps = true;

    protected $primaryKey = 'note_id';

    protected function casts(): array
    {
        return [
            'contents' => CleanHtml::class,
            'is_headnote' => 'boolean',
            'date_created' => 'datetime',
            'date_modified' => 'datetime',
        ];
    }

    /**
     * The task, submission or submission file.
     *
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'assoc_type', 'assoc_id');
    }

    /** @return MorphMany<SubmissionFile, $this> */
    public function files(): MorphMany
    {
        return $this->morphMany(SubmissionFile::class, 'owner', 'assoc_type', 'assoc_id');
    }

    /**
     * Null if the system wrote it.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

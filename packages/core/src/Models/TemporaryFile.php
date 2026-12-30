<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An upload that is not used yet. Only the user who uploaded it may use it. */
final class TemporaryFile extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_uploaded';

    public const UPDATED_AT = null;

    public $timestamps = true;

    protected $primaryKey = 'file_id';

    protected function casts(): array
    {
        return ['file_size' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** On the private disk. */
    public function path(): string
    {
        return "temp/{$this->file_name}";
    }
}

<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The note of a user who finds a comment inappropriate. */
final class UserCommentReport extends Model
{
    use HasFactory;

    public $timestamps = true;

    protected $primaryKey = 'user_comment_report_id';

    /** @return BelongsTo<UserComment, $this> */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(UserComment::class, 'user_comment_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

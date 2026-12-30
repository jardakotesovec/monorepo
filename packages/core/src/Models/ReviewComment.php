<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Casts\CleanHtml;
use Pkp\Core\Enums\Role;

/**
 * What a reviewer writes in a review without a form. `viewable` comments are
 * for the author and the editor, the others for the editor only.
 */
final class ReviewComment extends Model
{
    use HasFactory;

    private const TYPE_PEER_REVIEW = 1;

    public const CREATED_AT = 'date_posted';

    public const UPDATED_AT = 'date_modified';

    public $timestamps = true;

    protected $table = 'submission_comments';

    protected $primaryKey = 'comment_id';

    protected $attributes = [
        'comment_type' => self::TYPE_PEER_REVIEW,
        'role_id' => Role::Reviewer->value,
        'comment_title' => '',
        'viewable' => 0,
    ];

    protected static function booted(): void
    {
        // Old contexts have other kinds of comments in the same table.
        self::addGlobalScope('review', fn (Builder $query) => $query->where('comment_type', self::TYPE_PEER_REVIEW));
    }

    protected function casts(): array
    {
        return [
            'role_id' => Role::class,
            'comments' => CleanHtml::class,
            'viewable' => 'boolean',
            'date_posted' => 'datetime',
            'date_modified' => 'datetime',
        ];
    }

    #[Scope]
    protected function forAuthor(Builder $query): void
    {
        $query->where('viewable', 1);
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** @return BelongsTo<ReviewAssignment, $this> */
    public function reviewAssignment(): BelongsTo
    {
        return $this->belongsTo(ReviewAssignment::class, 'assoc_id');
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}

<?php

namespace App\Models;

use App\Casts\CleanHtml;
use App\Enums\CommentStatus;
use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** What a reader wrote about a published article. Everybody sees it once a moderator approved it. */
final class UserComment extends Model
{
    use HasFactory, HasSettings;

    public $timestamps = true;

    protected $primaryKey = 'user_comment_id';

    protected $attributes = ['is_approved' => false];

    protected function casts(): array
    {
        return [
            'comment_text' => CleanHtml::class,
            'is_approved' => 'boolean',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::dateTime('approved_at')->readOnly(),
            Field::integer('approved_by_user_id')->readOnly()->description('Who approved or hid it last.'),
        ];
    }

    /** What this reader sees: approved comments and their own. */
    #[Scope]
    protected function visibleTo(Builder $query, ?User $reader): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('is_approved', true)
            ->when($reader, fn (Builder $query) => $query->orWhere('user_id', $reader->id)));
    }

    public function status(): CommentStatus
    {
        return match (true) {
            $this->is_approved => CommentStatus::Approved,
            $this->approved_by_user_id !== null => CommentStatus::Hidden,
            default => CommentStatus::Waiting,
        };
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return BelongsTo<Publication, $this> */
    public function publication(): BelongsTo
    {
        return $this->belongsTo(Publication::class, 'publication_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return HasMany<UserCommentReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(UserCommentReport::class, 'user_comment_id');
    }
}

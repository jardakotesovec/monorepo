<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** The authors' answer to the reviews of a round. An editor confirms it before it can be public. */
final class ReviewRoundAuthorResponse extends Model
{
    use HasFactory, HasSettings;

    public $timestamps = true;

    protected $primaryKey = 'response_id';

    protected function casts(): array
    {
        return [
            'date_confirmed' => 'datetime',
            'date_reverted' => 'datetime',
        ];
    }

    public static function fields(): array
    {
        return [
            Field::html('text')->storedAs('authorResponse')->localized()->rules('required'),
            Field::integer('confirmation_changed_by_user_id')->readOnly(),
            Field::integer('last_modified_by_id')->readOnly(),
        ];
    }

    /** @return BelongsTo<ReviewRound, $this> */
    public function reviewRound(): BelongsTo
    {
        return $this->belongsTo(ReviewRound::class, 'review_round_id');
    }

    /**
     * Who handed it in.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * The contributors of the publication in whose name it was written.
     *
     * @return BelongsToMany<Contributor, $this>
     */
    public function contributors(): BelongsToMany
    {
        return $this->belongsToMany(Contributor::class, 'review_round_author_response_authors', 'response_id', 'author_id');
    }

    public function isConfirmed(): bool
    {
        return $this->date_confirmed !== null;
    }
}

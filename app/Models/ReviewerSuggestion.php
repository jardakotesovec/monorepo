<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\HasPersonName;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A reviewer that the author proposes. Approved when an editor adds that person as a reviewer. */
final class ReviewerSuggestion extends Model
{
    use HasFactory, HasPersonName, HasSettings;

    public $timestamps = true;

    protected $primaryKey = 'reviewer_suggestion_id';

    protected function casts(): array
    {
        return ['approved_at' => 'datetime'];
    }

    public static function fields(): array
    {
        return [
            Field::string('given_name')->localized()->rules('required', 'max:255'),
            Field::string('family_name')->localized()->rules('max:255'),
            Field::string('affiliation')->localized()->rules('required'),
            Field::html('suggestion_reason')->localized()->rules('required'),
        ];
    }

    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('approved_at');
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** @return BelongsTo<User, $this> */
    public function suggestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'suggesting_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_id');
    }

    /**
     * The user that the suggested person became.
     *
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function isApproved(): bool
    {
        return $this->approved_at !== null;
    }

    public function name(?string $locale = null): string
    {
        return $this->givenAndFamilyName($locale) ?? $this->email;
    }
}

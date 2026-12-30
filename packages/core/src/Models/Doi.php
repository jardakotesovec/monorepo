<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** A DOI and its registration. The versions of a submission can share one. */
final class Doi extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'doi_id';

    protected $attributes = ['status' => DoiStatus::Unregistered->value];

    protected function casts(): array
    {
        return ['status' => DoiStatus::class];
    }

    public static function fields(): array
    {
        return [
            Field::string('registration_agency')->readOnly()->description('Plugin that registered the DOI. Null if it was marked as registered by hand.'),
            Field::string('registration_reference')->readOnly()->description('How the agency calls the last deposit.'),
            Field::string('registration_message')->readOnly()->description('What the agency answered to the last deposit, or why it failed.'),
        ];
    }

    /** What the agency does not know yet, or not in its present form. */
    #[Scope]
    protected function depositable(Builder $query): void
    {
        $query->whereIn('status', DoiStatus::depositable());
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return HasMany<Publication, $this> */
    public function publications(): HasMany
    {
        return $this->hasMany(Publication::class, 'doi_id');
    }

    /** @return HasOne<ReviewAssignment, $this> */
    public function reviewAssignment(): HasOne
    {
        return $this->hasOne(ReviewAssignment::class, 'doi_id');
    }

    public function url(): string
    {
        return 'https://doi.org/'.strtr($this->doi, [
            '%' => '%25', '"' => '%22', '#' => '%23', ' ' => '%20', '<' => '%3c', '>' => '%3e', '{' => '%7b',
        ]);
    }
}

<?php

namespace Funding;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;

/**
 * Money for the research behind a submission.
 *
 * @property int $submission_id
 * @property string $funder
 * @property string|null $number
 * @property CarbonImmutable|null $report_due_date
 * @property CarbonImmutable|null $report_date
 * @property CarbonImmutable|null $reminded_at
 * @property CarbonImmutable|null $confirmed_at
 */
final class Grant extends Model
{
    protected $table = 'funding_grants';

    protected $primaryKey = 'grant_id';

    protected function casts(): array
    {
        return ['report_due_date' => 'immutable_date', 'report_date' => 'immutable_date', 'reminded_at' => 'immutable_datetime', 'confirmed_at' => 'immutable_datetime'];
    }

    /** @return HasMany<self, Submission> of one submission, which gets this as its relation "grants" */
    public static function of(Submission $submission): HasMany
    {
        return $submission->hasMany(self::class, 'submission_id');
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }
}

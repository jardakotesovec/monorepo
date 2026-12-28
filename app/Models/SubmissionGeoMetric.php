<?php

namespace App\Models;

use App\Models\Concerns\CountsByMonth;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Usage of an article from one place in one month. An unknown country, region or city is empty. */
final class SubmissionGeoMetric extends Model
{
    use CountsByMonth, HasFactory;

    protected $table = 'metrics_submission_geo_monthly';

    protected $primaryKey = 'metrics_submission_geo_monthly_id';

    protected $attributes = ['country' => '', 'region' => '', 'city' => ''];

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }
}

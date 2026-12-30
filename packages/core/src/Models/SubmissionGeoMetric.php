<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Concerns\CountsByMonth;

/** Usage of a published work from one place in one month. An unknown country, region or city is empty. */
final class SubmissionGeoMetric extends Model
{
    use CountsByMonth, HasFactory;

    protected $table = 'metrics_submission_geo_monthly';

    protected $primaryKey = 'metrics_submission_geo_monthly_id';

    protected $attributes = ['country' => '', 'region' => '', 'city' => ''];

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }
}

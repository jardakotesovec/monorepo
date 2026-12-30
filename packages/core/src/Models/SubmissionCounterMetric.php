<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Concerns\CountsByMonth;

/** Usage of a published work by all readers in one month, counted by the rules of COUNTER. */
final class SubmissionCounterMetric extends Model
{
    use CountsByMonth, HasFactory;

    protected $table = 'metrics_counter_submission_monthly';

    protected $primaryKey = 'metrics_counter_submission_monthly_id';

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

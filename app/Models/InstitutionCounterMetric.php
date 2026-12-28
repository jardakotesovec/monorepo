<?php

namespace App\Models;

use App\Models\Concerns\CountsByMonth;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Usage of an article from the network of one institution in one month, counted by the rules of COUNTER. */
final class InstitutionCounterMetric extends Model
{
    use CountsByMonth, HasFactory;

    protected $table = 'metrics_counter_submission_institution_monthly';

    protected $primaryKey = 'metrics_counter_submission_institution_monthly_id';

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

    /** @return BelongsTo<Institution, $this> */
    public function institution(): BelongsTo
    {
        return $this->belongsTo(Institution::class, 'institution_id')->withTrashed();
    }
}

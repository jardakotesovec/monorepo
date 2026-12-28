<?php

namespace App\Models;

use App\Enums\UsageFileType;
use App\Enums\UsageType;
use App\Models\Concerns\CountsByDay;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Views of the abstract or of one file of an article on one day. */
final class SubmissionMetric extends Model
{
    use CountsByDay, HasFactory;

    protected $table = 'metrics_submission';

    protected $primaryKey = 'metrics_submission_id';

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'assoc_type' => UsageType::class,
            'file_type' => UsageFileType::class,
        ];
    }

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

    /** @return BelongsTo<Galley, $this> */
    public function galley(): BelongsTo
    {
        return $this->belongsTo(Galley::class, 'representation_id');
    }

    /** @return BelongsTo<SubmissionFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(SubmissionFile::class, 'submission_file_id');
    }
}

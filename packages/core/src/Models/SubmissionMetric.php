<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Models\Concerns\CountsByDay;

/** Views of the page or of one file of a published work on one day. The application says with its casts what else it counts (assoc_type). */
final class SubmissionMetric extends Model
{
    use CountsByDay, HasFactory;

    protected $table = 'metrics_submission';

    protected $primaryKey = 'metrics_submission_id';

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'file_type' => UsageFileType::class,
        ];
    }

    /** @return HasMany<self, Submission> `$submission->metrics` */
    public static function of(Submission $submission): HasMany
    {
        return $submission->hasMany(self::class, 'submission_id');
    }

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

    /** @return BelongsTo<Model, $this> what the file belongs to */
    public function representation(): BelongsTo
    {
        return $this->belongsTo(ApplicationDefinition::current()->representation(), 'representation_id');
    }

    /** @return BelongsTo<SubmissionFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(SubmissionFile::class, 'submission_file_id');
    }
}

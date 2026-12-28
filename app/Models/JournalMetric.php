<?php

namespace App\Models;

use App\Models\Concerns\CountsByDay;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Views of the homepage of a journal on one day. */
final class JournalMetric extends Model
{
    use CountsByDay, HasFactory;

    protected $table = 'metrics_context';

    protected $primaryKey = 'metrics_context_id';

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }
}

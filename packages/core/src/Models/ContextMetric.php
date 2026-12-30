<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Concerns\CountsByDay;

/** Views of the homepage of a context on one day. */
final class ContextMetric extends Model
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

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Models\Concerns\CountsByDay;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Model;

/** Views of the table of contents or of one galley of an issue on one day. */
final class IssueMetric extends Model
{
    use CountsByDay, HasFactory;

    protected $table = 'metrics_issue';

    protected $primaryKey = 'metrics_issue_id';

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return BelongsTo<Issue, $this> */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }

    /** @return BelongsTo<IssueGalley, $this> */
    public function galley(): BelongsTo
    {
        return $this->belongsTo(IssueGalley::class, 'issue_galley_id');
    }
}

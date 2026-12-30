<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Pkp\Core\Models\Model;

/** The file behind an issue galley. */
final class IssueFile extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_uploaded';

    public const UPDATED_AT = 'date_modified';

    public $timestamps = true;

    protected $primaryKey = 'file_id';

    /** The column is mandatory, but there is only this one kind of content. */
    protected $attributes = ['content_type' => 1];

    protected function casts(): array
    {
        return ['file_size' => 'integer'];
    }

    /** @return BelongsTo<Issue, $this> */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }

    /** @return HasOne<IssueGalley, $this> */
    public function galley(): HasOne
    {
        return $this->hasOne(IssueGalley::class, 'file_id');
    }

    /** On the private disk. */
    public function path(): string
    {
        return "journals/{$this->issue->journal_id}/issues/{$this->issue_id}/public/{$this->file_name}";
    }
}

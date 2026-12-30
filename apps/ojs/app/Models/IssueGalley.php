<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\HasUrlPath;
use Pkp\Core\Models\Model;

/** A whole issue as one file. */
final class IssueGalley extends Model
{
    use HasFactory, HasSettings, HasUrlPath;

    protected $primaryKey = 'galley_id';

    protected function casts(): array
    {
        return ['seq' => 'float'];
    }

    public static function fields(): array
    {
        return [
            Field::string('publisher_id')->storedAs('pub-id::publisher-id'),
        ];
    }

    /** @return BelongsTo<Issue, $this> */
    public function issue(): BelongsTo
    {
        return $this->belongsTo(Issue::class, 'issue_id');
    }

    /** @return BelongsTo<IssueFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(IssueFile::class, 'file_id');
    }

    /** Needs the issue with its journal. */
    public function url(): string
    {
        return "{$this->issue->url()}/{$this->urlId()}";
    }
}

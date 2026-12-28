<?php

namespace App\Models;

use App\Fields\Field;
use App\Models\Concerns\AppendsToList;
use App\Models\Concerns\HasSettings;
use App\Models\Concerns\NamedByRor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Who paid for the research. All versions of a submission share the funders. */
final class Funder extends Model
{
    use AppendsToList, HasFactory, HasSettings, NamedByRor;

    protected $primaryKey = 'funder_id';

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->description('Only for a funder without a ROR id. Otherwise the name comes from the registry.'),
            Field::list('grants', [
                'grantNumber' => ['nullable', 'string'],
                'grantName' => ['nullable', 'string'],
                'grantDoi' => ['nullable', 'string', 'regex:#^10[.][0-9]{4,}/\S+$#i'],
            ])->default([]),
        ];
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    protected function listKey(): string
    {
        return 'submission_id';
    }
}

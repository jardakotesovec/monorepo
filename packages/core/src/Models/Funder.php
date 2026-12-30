<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\AppendsToList;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\NamedByRor;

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

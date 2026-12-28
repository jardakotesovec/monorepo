<?php

namespace App\Models;

use App\Enums\ContributorRoleType;
use App\Fields\Field;
use App\Models\Concerns\HasSettings;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** What a journal calls the people in its list of contributors, e.g. "Author" or "Translator". */
final class ContributorRole extends Model
{
    use HasFactory, HasSettings;

    protected $primaryKey = 'contributor_role_id';

    protected function casts(): array
    {
        return ['contributor_role_identifier' => ContributorRoleType::class];
    }

    public static function fields(): array
    {
        return [
            Field::string('name')->localized()->rules('required', 'max:255'),
        ];
    }

    /** @return BelongsTo<Journal, $this> */
    public function journal(): BelongsTo
    {
        return $this->belongsTo(Journal::class, 'context_id');
    }

    /** @return BelongsToMany<Contributor, $this> */
    public function contributors(): BelongsToMany
    {
        return $this->belongsToMany(Contributor::class, 'credit_contributor_roles', 'contributor_role_id', 'contributor_id');
    }
}

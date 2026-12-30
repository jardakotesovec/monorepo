<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;

/** What a context calls the people in its list of contributors, e.g. "Author" or "Translator". */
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

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return BelongsToMany<Contributor, $this> */
    public function contributors(): BelongsToMany
    {
        return $this->belongsToMany(Contributor::class, 'credit_contributor_roles', 'contributor_role_id', 'contributor_id');
    }
}

<?php

namespace App\Models\Concerns;

use App\Models\RorOrganization;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An organisation that is either picked from the Research Organization Registry
 * (column `ror`) or typed in (field `name`). The registry is always loaded
 * along, because without it there is no name to show.
 */
trait NamedByRor
{
    public function initializeNamedByRor(): void
    {
        $this->with[] = 'organization';
    }

    /** @return BelongsTo<RorOrganization, $this> */
    public function organization(): BelongsTo
    {
        return $this->belongsTo(RorOrganization::class, 'ror', 'ror');
    }

    public function displayName(?string $locale = null): string
    {
        return $this->organization?->displayName($locale) ?? $this->name->best($locale) ?? $this->ror ?? '';
    }
}

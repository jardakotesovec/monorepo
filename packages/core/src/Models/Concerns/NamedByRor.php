<?php

namespace Pkp\Core\Models\Concerns;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Casts\WebAddress;
use Pkp\Core\Models\RorOrganization;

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
        $this->mergeCasts(['ror' => WebAddress::class]);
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

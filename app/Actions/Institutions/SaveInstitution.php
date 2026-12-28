<?php

namespace App\Actions\Institutions;

use App\Models\Institution;
use App\Models\InstitutionIpRange;
use Illuminate\Support\Facades\DB;

final readonly class SaveInstitution
{
    /**
     * @param  array<string, mixed>  $changes  by attribute name; localized values are merged
     * @param  list<string>|null  $ipRanges  all of them, as InstitutionIpRange::fromText() reads them; null to leave them
     */
    public function handle(Institution $institution, array $changes, ?array $ipRanges): void
    {
        DB::transaction(function () use ($institution, $changes, $ipRanges) {
            $institution->patch($changes)->save();

            if ($ipRanges !== null) {
                $institution->ipRanges()->delete();
                $institution->ipRanges()->saveMany(array_map(InstitutionIpRange::fromText(...), $ipRanges));
            }
        });
    }
}

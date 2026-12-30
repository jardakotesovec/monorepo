<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\Institution;

/** @mixin Institution */
final class InstitutionResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            ...$this->fields(),
            'ror' => $this->ror,
            /** @var list<string> */
            'ipRanges' => $this->ipRanges->pluck('ip_string'),
            ...$this->can(),
        ];
    }
}

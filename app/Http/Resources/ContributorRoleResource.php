<?php

namespace App\Http\Resources;

use App\Models\ContributorRole;
use Illuminate\Http\Request;

/** @mixin ContributorRole */
final class ContributorRoleResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->enum($this->contributor_role_identifier),
            ...$this->fields(),
            'isInUse' => (bool) $this->resource->getAttribute('contributors_exists'),
            ...$this->can(),
        ];
    }
}

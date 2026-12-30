<?php

namespace Pkp\Core\Http\Resources\Publications;

use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;
use Pkp\Core\Models\Citation;

/** @mixin Citation */
final class CitationResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'rawCitation' => $this->raw_citation, ...$this->fields()];
    }
}

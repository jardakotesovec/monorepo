<?php

namespace App\Http\Resources\Publications;

use App\Http\Resources\Resource;
use App\Models\Citation;
use Illuminate\Http\Request;

/** @mixin Citation */
final class CitationResource extends Resource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'rawCitation' => $this->raw_citation, ...$this->fields()];
    }
}

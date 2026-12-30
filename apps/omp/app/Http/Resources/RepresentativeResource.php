<?php

namespace App\Http\Resources;

use App\Models\Representative;
use Illuminate\Http\Request;
use Pkp\Core\Http\Resources\Resource;

/** @mixin Representative */
final class RepresentativeResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'isSupplier' => $this->is_supplier,
            'role' => $this->role,
            'name' => $this->name,
            'representativeIdType' => $this->representative_id_type,
            'representativeIdValue' => $this->representative_id_value,
            'phone' => $this->phone,
            'email' => $this->email,
            'url' => $this->url,
        ];
    }
}

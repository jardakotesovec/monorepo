<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\AnnouncementType;

/** @mixin AnnouncementType */
final class AnnouncementTypeResource extends Resource
{
    protected array $abilities = ['update', 'delete'];

    public function toArray(Request $request): array
    {
        return ['id' => $this->id, ...$this->fields(), ...$this->can()];
    }
}

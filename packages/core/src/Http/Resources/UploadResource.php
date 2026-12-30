<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\TemporaryFile;

/** @mixin TemporaryFile */
final class UploadResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->original_file_name,
            'mimeType' => $this->file_type,
            'size' => $this->file_size,
        ];
    }
}

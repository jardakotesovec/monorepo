<?php

namespace App\Http\Resources;

use App\Models\TemporaryFile;
use Illuminate\Http\Request;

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

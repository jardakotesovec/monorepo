<?php

namespace App\Http\Resources;

use App\Website\Blocks\CustomBlock;
use Illuminate\Http\Request;

/** @mixin CustomBlock */
final class CustomBlockResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'key' => $this->key,
            'title' => $this->title,
            'content' => $this->content,
            'showTitle' => $this->showTitle,
        ];
    }
}

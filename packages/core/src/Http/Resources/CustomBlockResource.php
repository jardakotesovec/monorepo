<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Website\Blocks\CustomBlock;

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

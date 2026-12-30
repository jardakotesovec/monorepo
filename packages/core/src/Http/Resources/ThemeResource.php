<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Plugins\Manifest;

/** @mixin Manifest */
final class ThemeResource extends Resource
{
    public function __construct(Manifest $theme, private readonly Manifest $active)
    {
        parent::__construct($theme);
    }

    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'title' => __($this->title),
            'description' => __($this->description),
            'isActive' => $this->resource === $this->active,
        ];
    }
}

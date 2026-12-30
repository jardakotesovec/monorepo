<?php

namespace Pkp\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsInboundAttributes;
use Illuminate\Database\Eloquent\Model;
use Pkp\Core\Support\Html;

/** A column with rich text. Reduced to the allowed HTML when it is written, like Field::html(). */
final class CleanHtml implements CastsInboundAttributes
{
    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null ? null : Html::clean($value);
    }
}

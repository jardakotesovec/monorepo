<?php

namespace Pkp\Core\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * An address that somebody typed in and that a page makes a link of. What is no address of a page is read as null.
 *
 * @implements CastsAttributes<string, string>
 */
final class WebAddress implements CastsAttributes
{
    public static function harmless(?string $address): ?string
    {
        return preg_match('/^(javascript|vbscript|data):/i', preg_replace('/[\x00-\x20]+/', '', (string) $address)) === 1 ? null : $address;
    }

    public function get(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return self::harmless($value);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value;
    }
}

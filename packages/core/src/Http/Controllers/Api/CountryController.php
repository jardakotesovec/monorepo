<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Localization\CountryNames;

/** Countries to choose from in a form, named in the language of the reader. */
final class CountryController
{
    public function __invoke(): JsonResponse
    {
        $names = CountryNames::all();

        return response()->json(['data' => array_map(
            fn (string $code, string $name) => ['code' => $code, 'name' => $name],
            array_keys($names),
            $names,
        )]);
    }
}

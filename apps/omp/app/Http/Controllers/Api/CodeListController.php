<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ShowCodeListsRequest;
use App\Onix\CodeList;
use App\Onix\CodeLists;
use Illuminate\Http\JsonResponse;

/** What the codes of ONIX mean, in the language of the interface. */
final class CodeListController
{
    public function __invoke(ShowCodeListsRequest $request, CodeLists $codes): JsonResponse
    {
        return response()->json(['data' => collect($request->validated('names'))->mapWithKeys(
            fn (string $name) => [$name => $codes->choices($request->enumCase(CodeList::class, $name))],
        )]);
    }
}

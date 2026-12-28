<?php

namespace App\Http\Controllers\Api;

use App\Models\Journal;
use App\Models\Site;
use App\Website\Blocks\Blocks;
use Illuminate\Http\JsonResponse;

/** What can be chosen for the setting `sidebar` of the journal or the site. */
final class SidebarBlockController
{
    public function __invoke(Journal|Site $owner, Blocks $blocks): JsonResponse
    {
        $titles = $blocks->sidebarChoices($owner);

        return response()->json(['data' => array_map(
            fn (string $key, string $title) => ['key' => $key, 'title' => $title],
            array_keys($titles),
            $titles,
        )]);
    }
}

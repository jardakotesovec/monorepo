<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Blocks\Blocks;

/** What can be chosen for the setting `sidebar` of the context or the site. */
final class SidebarBlockController
{
    public function __invoke(Context|Site $owner, Blocks $blocks): JsonResponse
    {
        $titles = $blocks->sidebarChoices($owner);

        return response()->json(['data' => array_map(
            fn (string $key, string $title) => ['key' => $key, 'title' => $title],
            array_keys($titles),
            $titles,
        )]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Actions\Website\SaveNavigationMenu;
use App\Http\Requests\SaveNavigationMenuRequest;
use App\Http\Resources\NavigationMenuResource;
use App\Models\Journal;
use App\Models\NavigationMenu;
use App\Models\Site;
use App\Website\Themes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** The menus of the website. An item is in a menu on the first level or below an item of it. */
final class NavigationMenuController
{
    /** With the areas in which the theme shows a menu, and their names. */
    public function index(Journal|Site $owner, Themes $themes): AnonymousResourceCollection
    {
        return NavigationMenuResource::collection(NavigationMenu::query()->ofOwner($owner)->with('assignments')->orderBy('navigation_menu_id')->get()
            ->each->setRelation('journal', $owner instanceof Journal ? $owner : null))
            ->additional(['meta' => [/** @var array<string, string> */ 'areas' => array_map(__(...), $themes->of($owner)->menuAreas())]]);
    }

    public function store(SaveNavigationMenuRequest $request, Journal|Site $owner, SaveNavigationMenu $save): JsonResponse
    {
        $menu = NavigationMenu::newFor($owner);
        $save->handle($menu, ['area_name' => '', ...$request->changes()], $request->items());

        return $this->show($owner, $menu)->response()->setStatusCode(201);
    }

    public function show(Journal|Site $owner, NavigationMenu $navigationMenu): NavigationMenuResource
    {
        return new NavigationMenuResource($navigationMenu->load('assignments'));
    }

    public function update(SaveNavigationMenuRequest $request, Journal|Site $owner, NavigationMenu $navigationMenu, SaveNavigationMenu $save): NavigationMenuResource
    {
        $save->handle($navigationMenu, $request->changes(), $request->items());

        return $this->show($owner, $navigationMenu);
    }

    /** Its items stay for other menus. */
    public function destroy(Journal|Site $owner, NavigationMenu $navigationMenu): Response
    {
        $navigationMenu->delete();

        return response()->noContent();
    }
}

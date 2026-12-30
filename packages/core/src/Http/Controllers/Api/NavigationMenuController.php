<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Website\SaveNavigationMenu;
use Pkp\Core\Http\Requests\SaveNavigationMenuRequest;
use Pkp\Core\Http\Resources\NavigationMenuResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\Themes;

/** The menus of the website. An item is in a menu on the first level or below an item of it. */
final class NavigationMenuController
{
    /** With the areas in which the theme shows a menu, and their names. */
    public function index(Context|Site $owner, Themes $themes): AnonymousResourceCollection
    {
        return NavigationMenuResource::collection(NavigationMenu::query()->ofOwner($owner)->with('assignments')->orderBy('navigation_menu_id')->get()
            ->each->setRelation('context', $owner instanceof Context ? $owner : null))
            ->additional(['meta' => [/** @var array<string, string> */ 'areas' => array_map(__(...), $themes->of($owner)->menuAreas())]]);
    }

    public function store(SaveNavigationMenuRequest $request, Context|Site $owner, SaveNavigationMenu $save): JsonResponse
    {
        $menu = NavigationMenu::newFor($owner);
        $save->handle($menu, ['area_name' => '', ...$request->changes()], $request->items());

        return $this->show($owner, $menu)->response()->setStatusCode(201);
    }

    public function show(Context|Site $owner, NavigationMenu $navigationMenu): NavigationMenuResource
    {
        return new NavigationMenuResource($navigationMenu->load('assignments'));
    }

    public function update(SaveNavigationMenuRequest $request, Context|Site $owner, NavigationMenu $navigationMenu, SaveNavigationMenu $save): NavigationMenuResource
    {
        $save->handle($navigationMenu, $request->changes(), $request->items());

        return $this->show($owner, $navigationMenu);
    }

    /** Its items stay for other menus. */
    public function destroy(Context|Site $owner, NavigationMenu $navigationMenu): Response
    {
        $navigationMenu->delete();

        return response()->noContent();
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Enums\NavigationMenuItemType;
use App\Extensions\Contracts\MenuItemType;
use App\Http\Requests\SaveNavigationMenuItemRequest;
use App\Http\Resources\NavigationMenuItemResource;
use App\Models\Journal;
use App\Models\NavigationMenuItem;
use App\Models\Site;
use App\Website\MenuItemTypes;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** What menus can link to, custom pages included. */
final class NavigationMenuItemController
{
    /** What an item can lead to. */
    public function types(Journal|Site $owner, MenuItemTypes $types): JsonResponse
    {
        return response()->json(['data' => [
            ...array_map(fn (NavigationMenuItemType $type) => [
                'type' => Str::camel($type->name),
                'title' => __($type->title()),
                'description' => __($type->description()),
                /** @var string|null */
                'condition' => $type->condition() === null ? null : __($type->condition()),
            ], $types->builtIn($owner)),
            ...array_map(fn (MenuItemType $type) => [
                'type' => $type->name(),
                'title' => $type->title(),
                'description' => $type->description(),
                /** @var string|null */
                'condition' => null,
            ], $types->ofPlugins()),
        ]]);
    }

    public function index(Journal|Site $owner): AnonymousResourceCollection
    {
        return NavigationMenuItemResource::collection(NavigationMenuItem::query()->ofOwner($owner)->orderBy('navigation_menu_item_id')->get()
            ->each->setRelation('journal', $owner instanceof Journal ? $owner : null));
    }

    public function store(SaveNavigationMenuItemRequest $request, Journal|Site $owner): JsonResponse
    {
        $item = NavigationMenuItem::newFor($owner)->fill($request->changes());
        $item->save();

        return new NavigationMenuItemResource($item)->response()->setStatusCode(201);
    }

    public function show(Journal|Site $owner, NavigationMenuItem $navigationMenuItem): NavigationMenuItemResource
    {
        return new NavigationMenuItemResource($navigationMenuItem);
    }

    public function update(SaveNavigationMenuItemRequest $request, Journal|Site $owner, NavigationMenuItem $navigationMenuItem): NavigationMenuItemResource
    {
        $navigationMenuItem->patch($request->changes())->save();

        return new NavigationMenuItemResource($navigationMenuItem);
    }

    /** It goes out of all menus. Items below it are in none then. */
    public function destroy(Journal|Site $owner, NavigationMenuItem $navigationMenuItem): Response
    {
        DB::transaction(function () use ($navigationMenuItem) {
            $navigationMenuItem->childAssignments()->delete();
            $navigationMenuItem->delete();
        });

        return response()->noContent();
    }
}

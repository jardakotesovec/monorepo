<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Extensions\Contracts\HasChoices;
use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Http\Requests\SaveNavigationMenuItemRequest;
use Pkp\Core\Http\Resources\NavigationMenuItemResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\MenuItemTypes;

/** What menus can link to, custom pages included. */
final class NavigationMenuItemController
{
    /** What an item can lead to. */
    public function types(Context|Site $owner, MenuItemTypes $types): JsonResponse
    {
        return response()->json(['data' => [
            ...array_map(fn (NavigationMenuItemType $type) => [
                'type' => Str::camel($type->name),
                'title' => __($type->title()),
                'description' => __($type->description()),
                /** @var string|null */
                'condition' => $type->condition() === null ? null : __($type->condition()),
                'choices' => [],
            ], $types->builtIn($owner)),
            ...array_map(fn (MenuItemType $type) => [
                'type' => $type->name(),
                'title' => $type->title(),
                'description' => $type->description(),
                /** @var string|null */
                'condition' => $type->condition(),
                /** @var list<array{value: string, title: string}> of which the item has one as its path */
                'choices' => $type instanceof HasChoices ? collect($type->choices($owner))
                    ->map(fn (string $title, int|string $value) => ['value' => (string) $value, 'title' => $title])->values()->all() : [],
            ], $types->added($owner)),
        ]]);
    }

    public function index(Context|Site $owner): AnonymousResourceCollection
    {
        return NavigationMenuItemResource::collection(NavigationMenuItem::query()->ofOwner($owner)->orderBy('navigation_menu_item_id')->get()
            ->each->setRelation('context', $owner instanceof Context ? $owner : null));
    }

    public function store(SaveNavigationMenuItemRequest $request, Context|Site $owner): JsonResponse
    {
        $item = NavigationMenuItem::newFor($owner)->fill($request->changes());
        $item->save();

        return new NavigationMenuItemResource($item)->response()->setStatusCode(201);
    }

    public function show(Context|Site $owner, NavigationMenuItem $navigationMenuItem): NavigationMenuItemResource
    {
        return new NavigationMenuItemResource($navigationMenuItem);
    }

    public function update(SaveNavigationMenuItemRequest $request, Context|Site $owner, NavigationMenuItem $navigationMenuItem): NavigationMenuItemResource
    {
        $navigationMenuItem->patch($request->changes())->save();

        return new NavigationMenuItemResource($navigationMenuItem);
    }

    /** It goes out of all menus. Items below it are in none then. */
    public function destroy(Context|Site $owner, NavigationMenuItem $navigationMenuItem): Response
    {
        DB::transaction(function () use ($navigationMenuItem) {
            $navigationMenuItem->childAssignments()->delete();
            $navigationMenuItem->delete();
        });

        return response()->noContent();
    }
}

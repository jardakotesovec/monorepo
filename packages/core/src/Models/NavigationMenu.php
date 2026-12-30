<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Models\Concerns\OfContextOrSite;

/**
 * A menu of the website. The theme shows it in the area `area_name`. Menus of
 * the site have no context.
 */
final class NavigationMenu extends Model
{
    use HasFactory, OfContextOrSite;

    protected $primaryKey = 'navigation_menu_id';

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /**
     * The places of the items in this menu, on all levels.
     *
     * @return HasMany<NavigationMenuItemAssignment, $this>
     */
    public function assignments(): HasMany
    {
        return $this->hasMany(NavigationMenuItemAssignment::class, 'navigation_menu_id')
            ->orderBy('seq')
            ->orderBy('navigation_menu_item_assignment_id');
    }

    /** @return BelongsToMany<NavigationMenuItem, $this> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(NavigationMenuItem::class, 'navigation_menu_item_assignments', 'navigation_menu_id', 'navigation_menu_item_id')
            ->withPivot('parent_id', 'seq')
            ->orderByPivot('seq');
    }

    /** @return Collection<int, NavigationMenuItemAssignment> the first level, or the entries below one */
    public function entries(?NavigationMenuItemAssignment $below = null): Collection
    {
        return $this->assignments->where('parent_id', $below?->navigation_menu_item_id)->values();
    }
}

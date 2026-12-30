<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The place of an item in a menu. `parent_id` is the id of the menu item above
 * it, not of that item's assignment.
 */
final class NavigationMenuItemAssignment extends Model
{
    use HasFactory;

    protected $primaryKey = 'navigation_menu_item_assignment_id';

    protected function casts(): array
    {
        return ['seq' => 'integer'];
    }

    /** @return BelongsTo<NavigationMenu, $this> */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(NavigationMenu::class, 'navigation_menu_id');
    }

    /** @return BelongsTo<NavigationMenuItem, $this> */
    public function item(): BelongsTo
    {
        return $this->belongsTo(NavigationMenuItem::class, 'navigation_menu_item_id');
    }

    /** @return BelongsTo<NavigationMenuItem, $this> */
    public function parentItem(): BelongsTo
    {
        return $this->belongsTo(NavigationMenuItem::class, 'parent_id');
    }
}

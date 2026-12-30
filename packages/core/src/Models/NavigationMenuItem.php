<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Fields\Field;
use Pkp\Core\Models\Concerns\HasSettings;
use Pkp\Core\Models\Concerns\OfContextOrSite;
use Pkp\Core\Website\MenuItemTypes;

/**
 * Something a menu can link to. It can be in several menus or in none. Items of
 * the site have no context.
 *
 * `type` is a plain string because plugins add types of their own.
 */
final class NavigationMenuItem extends Model
{
    use HasFactory, HasSettings, OfContextOrSite;

    protected $primaryKey = 'navigation_menu_item_id';

    public static function fields(): array
    {
        return [
            Field::string('title')->localized()->rules('max:255')->description('Empty for the standard title of the type.'),
            Field::html('content')->trusted()->localized()->description('Text of the page, for the type "custom".'),
            Field::string('remote_url')->localized()->rules('url:http,https'),
            Field::string('query_params')->localized()->description('Added to the address of the page.'),
            Field::string('title_locale_key')->hidden(),
        ];
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /** @return HasMany<NavigationMenuItemAssignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(NavigationMenuItemAssignment::class, 'navigation_menu_item_id');
    }

    /**
     * The places of other items below this one.
     *
     * @return HasMany<NavigationMenuItemAssignment, $this>
     */
    public function childAssignments(): HasMany
    {
        return $this->hasMany(NavigationMenuItemAssignment::class, 'parent_id');
    }

    /** Null if the application or a plugin defined the type. */
    public function builtInType(): ?NavigationMenuItemType
    {
        return NavigationMenuItemType::tryFrom($this->type ?? '');
    }

    /**
     * The title given by the managers in this language. Without one, items that
     * came with the context have a translated title, others that of another language.
     *
     * @param  User|null  $reader  whose name stands in the title of the account menu
     */
    public function displayTitle(?User $reader = null, ?string $locale = null): string
    {
        $title = $this->title->in($locale ?? app()->getLocale())
            ?? (filled($this->title_locale_key) ? __($this->title_locale_key, [], $locale) : null)
            ?? $this->title->best($locale)
            ?? $this->titleOfType($locale);

        return str_replace('{$loggedInUsername}', (string) $reader?->username, $title);
    }

    private function titleOfType(?string $locale): string
    {
        $type = $this->builtInType();

        return $type === null
            ? (string) app(MenuItemTypes::class)->named((string) $this->type)?->title()
            : __($type->title(), [], $locale);
    }
}
